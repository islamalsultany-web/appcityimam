<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class WeahunterWeather
{
    private const BASE_URL = 'https://global-api.weahunter.com';

    public static function cityName(): string
    {
        $city = trim((string) config('weather.city'));
        if (preg_match('/\p{L}/u', $city) !== 1 || preg_match('/[?؟\x{FFFD}]/u', $city) !== 0) {
            // Unicode escapes survive transfers that accidentally change file encoding.
            return "\u{0643}\u{0631}\u{0628}\u{0644}\u{0627}\u{0621}";
        }

        return $city;
    }

    private function present(array $snapshot, bool $stale): array
    {
        // Location labels come from current settings, including for older cached data.
        return array_replace($snapshot, ['city' => self::cityName(), 'stale' => $stale]);
    }

    public function get(): ?array
    {
        $token = (string) config('weather.token');
        $longitude = (float) config('weather.longitude');
        $latitude = (float) config('weather.latitude');
        if ($token === '' || ! is_finite($longitude) || ! is_finite($latitude)
            || abs($longitude) > 180 || abs($latitude) > 90) {
            return null;
        }

        $today = now('Asia/Baghdad')->format('Y-m-d');
        $key = 'weather:weahunter:v1:'.hash('sha256', "$token|$longitude|$latitude|$today");
        $fresh = Cache::get($key.':fresh');
        if (is_array($fresh)) {
            return $this->present($fresh, false);
        }

        $previous = Cache::get($key.':previous');
        $fallback = is_array($previous) ? $this->present($previous, true) : null;
        if (Cache::has($key.':retry')) {
            return $fallback;
        }

        $lock = Cache::lock($key.':lock', 20);
        if (! $lock->get()) {
            return $fallback;
        }

        try {
            // A concurrent request may have completed while we acquired the lock.
            $fresh = Cache::get($key.':fresh');
            if (is_array($fresh)) {
                return $this->present($fresh, false);
            }

            $query = ['location' => "$longitude,$latitude", 'token' => $token];
            $responses = Http::pool(fn (Pool $pool) => [
                $pool->as('current')->acceptJson()->connectTimeout(3)->timeout(8)
                    ->get(self::BASE_URL.'/v1/global/weather/h5/home/detail', $query),
                $pool->as('forecast')->acceptJson()->connectTimeout(3)->timeout(8)
                    ->get(self::BASE_URL.'/v1/global/weather/h5/forecast/day/detail', $query + ['lon' => $longitude, 'lat' => $latitude]),
            ]);

            $current = $this->result($responses['current'] ?? null);
            $forecast = $this->result($responses['forecast'] ?? null);
            $days = [];
            foreach (($forecast['day_datas'] ?? []) as $day) {
                if (! is_array($day)) {
                    continue;
                }
                $date = $this->date($day['fc_time'] ?? null);
                $minimum = $this->number($day['tem_min'] ?? null, -100, 70);
                $maximum = $this->number($day['tem_max'] ?? null, -100, 70);
                if ($date === null || $date < $today || $minimum === null || $maximum === null || $minimum > $maximum) {
                    continue;
                }
                $days[$date] = [
                    'date' => $date,
                    'minimum' => $minimum,
                    'maximum' => $maximum,
                    'condition' => $this->condition($day['wp_code'] ?? ''),
                    'rain_probability' => $this->number($day['pre_pro'] ?? null, 0, 100),
                ];
            }
            ksort($days);
            $temperature = $this->number($current['tem'] ?? null, -100, 70);
            if ($temperature === null || ! isset($days[$today])) {
                throw new RuntimeException('Incomplete weather response.');
            }

            $wind = $this->number($current['ws'] ?? null, 0, 150);
            $snapshot = [
                'temperature' => $temperature,
                'feels_like' => $this->number($current['real_tem'] ?? null, -120, 90),
                'humidity' => $this->number($current['rh'] ?? null, 0, 100),
                'wind_kmh' => $wind === null ? null : round($wind * 3.6, 1),
                'condition' => $this->condition($current['wp_code'] ?? '', (int) ($current['dayFlag'] ?? 0) === 1),
                'minimum' => $days[$today]['minimum'],
                'maximum' => $days[$today]['maximum'],
                'forecast' => array_slice(array_values($days), 0, 15),
                'updated_at' => now('Asia/Baghdad')->toIso8601String(),
                'source_url' => 'https://transsion-h5.weahunter.com/15DaysWeather?'.http_build_query([
                    'lan' => 'ar', 'location' => "$longitude,$latitude", 'par' => 'transsion', 'level' => 3,
                ]),
            ];

            Cache::put($key.':fresh', $snapshot, 600);
            Cache::put($key.':previous', $snapshot, 10800);
            Cache::forget($key.':retry');

            return $this->present($snapshot, false);
        } catch (Throwable) {
            // Do not log request URLs: they contain the provider token.
            Cache::put($key.':retry', true, 60);

            return $fallback;
        } finally {
            $lock->release();
        }
    }

    private function result(mixed $response): array
    {
        if (! $response instanceof Response || ! $response->successful()
            || $response->json('status') !== 0 || ! is_array($response->json('result'))) {
            throw new RuntimeException('Weather service is unavailable.');
        }

        return $response->json('result');
    }

    private function number(mixed $value, float $minimum, float $maximum): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }
        $number = (float) $value;

        return is_finite($number) && $number >= $minimum && $number <= $maximum ? $number : null;
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})(\d{2})(\d{2})$/D', $value, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return "$parts[1]-$parts[2]-$parts[3]";
    }

    private function condition(mixed $code, bool $night = false): array
    {
        $code = str_pad((string) $code, 2, '0', STR_PAD_LEFT);
        [$label, $icon] = match ($code) {
            '00' => [$night ? 'صافٍ ليلًا' : 'مشمس', $night ? '🌙' : '☀️'],
            '01' => ['غائم جزئيًا', '⛅'],
            '02' => ['غائم', '☁️'],
            '03' => ['زخات مطر', '🌦️'],
            '04', '05' => ['عواصف رعدية', '⛈️'],
            '06', '19' => ['أمطار متجمدة', '🌨️'],
            '07', '21' => ['أمطار خفيفة', '🌧️'],
            '08', '22' => ['أمطار متوسطة', '🌧️'],
            '09', '10', '11', '12', '23', '24', '25' => ['أمطار غزيرة', '🌧️'],
            '13', '14', '15', '16', '17', '26', '27', '28', '302' => ['ثلوج', '🌨️'],
            '18', '32', '49', '57', '58' => ['ضباب', '🌫️'],
            '20', '29', '30', '31' => ['غبار وأتربة', '🌫️'],
            '53', '54', '55', '56' => ['ضباب دخاني', '🌫️'],
            '301' => ['أمطار', '🌧️'],
            default => ['حالة الطقس', '🌡️'],
        };

        return ['label' => $label, 'icon' => $icon];
    }
}
