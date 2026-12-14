<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Services\WeahunterWeather;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalWeatherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Baghdad'));
        config(['weather.token' => 'weather-test-token', 'weather.longitude' => 44.088, 'weather.latitude' => 32.608, 'weather.city' => 'كربلاء']);
        Http::preventStrayRequests();
    }

    private function fixtures(float $temperature = 12.5): array
    {
        $days = [];
        for ($index = 0; $index < 15; $index++) {
            $days[] = ['fc_time' => now('Asia/Baghdad')->addDays($index)->format('Ymd'), 'tem_min' => 8, 'tem_max' => 17,
                'wp_code' => '02', 'pre_pro' => 0];
        }

        return [
            'current' => ['status' => 0, 'result' => ['tem' => $temperature, 'real_tem' => 9.8, 'rh' => 75, 'ws' => 1.5, 'wp_code' => '02', 'dayFlag' => 0]],
            'forecast' => ['status' => 0, 'result' => ['day_datas' => $days]],
        ];
    }

    private function fakeWeather(?array $fixtures = null): void
    {
        $fixtures ??= $this->fixtures();
        Http::fake([
            'https://global-api.weahunter.com/v1/global/weather/h5/home/detail*' => Http::response($fixtures['current']),
            'https://global-api.weahunter.com/v1/global/weather/h5/forecast/day/detail*' => Http::response($fixtures['forecast']),
        ]);
    }

    private function signIn(): void
    {
        $this->actingAs(AppUser::factory()->create(['role' => 'asker', 'must_change_credentials' => false]));
    }

    public function test_weather_requires_login_and_portal_renders_without_waiting_for_the_provider(): void
    {
        $this->get(route('portal.weather'))->assertRedirect(route('login.form'));
        $this->signIn();
        $this->get(route('home'))->assertOk()->assertSee('data-weather-url', false)->assertSee('المصدر: Weahunter')
            ->assertDontSee('weather-test-token')->assertDontSee('api.open-meteo.com');
        Http::assertNothingSent();
    }

    public function test_weather_returns_current_conditions_and_fifteen_days_without_exposing_the_token(): void
    {
        $this->fakeWeather();
        $this->signIn();
        $this->getJson(route('portal.weather', ['latitude' => 0, 'longitude' => 0]))
            ->assertOk()->assertJsonPath('available', true)->assertJsonPath('city', 'كربلاء')
            ->assertJsonPath('temperature', 12.5)->assertJsonPath('wind_kmh', 5.4)
            ->assertJsonPath('condition.label', 'غائم')->assertJsonPath('minimum', 8)
            ->assertJsonPath('maximum', 17)->assertJsonPath('stale', false)->assertJsonCount(15, 'forecast')
            ->assertJsonPath('forecast.0.date', '2026-12-14')->assertJsonPath('forecast.0.rain_probability', 0)
            ->assertDontSee('weather-test-token');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['location'] === '44.088,32.608' && $request['token'] === 'weather-test-token');
    }

    public function test_cached_weather_is_shared_between_requests_and_refreshes_after_ten_minutes(): void
    {
        $this->fakeWeather();
        $weather = app(WeahunterWeather::class);
        $first = $weather->get();
        $this->assertSame($first, $weather->get());
        Http::assertSentCount(2);
        $this->travel(11)->minutes();
        $updated = $weather->get();
        $this->assertNotSame($first['updated_at'], $updated['updated_at']);
        $this->assertFalse($updated['stale']);
        Http::assertSentCount(4);
    }

    public function test_corrupted_city_names_are_replaced_and_cached_readings_use_the_current_name(): void
    {
        foreach (['??????', 'كرب�لاء', '', "\xFF"] as $city) {
            config(['weather.city' => $city]);
            $this->assertSame('كربلاء', WeahunterWeather::cityName());
        }

        $this->fakeWeather();
        $weather = app(WeahunterWeather::class);
        $this->assertSame('كربلاء', $weather->get()['city']);

        config(['weather.city' => '  النجف  ']);
        $this->assertSame('النجف', $weather->get()['city']);
        Http::assertSentCount(2);

        config(['weather.city' => '??????']);
        $this->signIn();
        $this->get(route('home'))->assertOk()->assertSee('<span id="weatherCity">كربلاء</span>', false);
        $this->getJson(route('portal.weather'))->assertOk()->assertJsonPath('city', 'كربلاء');
    }

    public function test_provider_failure_keeps_the_last_good_weather_and_throttles_retries(): void
    {
        $available = true;
        $fixtures = $this->fixtures();
        Http::fake(function ($request) use (&$available, $fixtures) {
            if (! $available) return Http::response(['status' => 401], 401);

            return Http::response($fixtures[str_contains($request->url(), '/home/detail') ? 'current' : 'forecast']);
        });
        $weather = app(WeahunterWeather::class);
        $first = $weather->get();
        $this->travel(11)->minutes();
        $available = false;
        $stale = $weather->get();
        $this->assertTrue($stale['stale']);
        $this->assertSame($first['updated_at'], $stale['updated_at']);
        $this->assertSame($first['temperature'], $stale['temperature']);
        Http::assertSentCount(4);
        $this->assertSame($stale, $weather->get());
        Http::assertSentCount(4);
        $this->travel(3)->hours();
        $this->assertNull($weather->get());
    }

    public function test_unavailable_weather_is_a_safe_retryable_response_without_breaking_the_portal(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            return Http::failedConnection();
        });
        $this->signIn();
        $this->getJson(route('portal.weather'))->assertStatus(503)->assertHeader('Retry-After', '60')
            ->assertJsonPath('available', false)->assertDontSee('weather-test-token');
        $this->getJson(route('portal.weather'))->assertStatus(503);
        $this->assertSame(2, $attempts);
        $this->get(route('home'))->assertOk();
    }

    public function test_incomplete_invalid_or_wrong_day_responses_are_not_presented_as_weather(): void
    {
        foreach (['temperature', 'status', 'date', 'range'] as $invalid) {
            Cache::flush();
            $fixtures = $this->fixtures();
            if ($invalid === 'temperature') $fixtures['current']['result']['tem'] = 'invalid';
            if ($invalid === 'status') unset($fixtures['current']['status']);
            if ($invalid === 'date') $fixtures['forecast']['result']['day_datas'][0]['fc_time'] = '20260231';
            if ($invalid === 'range') $fixtures['forecast']['result']['day_datas'][0]['tem_min'] = 30;
            $this->fakeWeather($fixtures);
            $this->assertNull(app(WeahunterWeather::class)->get(), $invalid);
        }
    }

    public function test_zero_values_are_preserved_and_missing_optional_readings_stay_null(): void
    {
        $fixtures = $this->fixtures(0);
        $fixtures['current']['result']['rh'] = 0;
        $fixtures['current']['result']['ws'] = 0;
        unset($fixtures['current']['result']['real_tem']);
        $this->fakeWeather($fixtures);
        $weather = app(WeahunterWeather::class)->get();
        $this->assertSame(0.0, $weather['temperature']);
        $this->assertSame(0.0, $weather['humidity']);
        $this->assertSame(0.0, $weather['wind_kmh']);
        $this->assertNull($weather['feels_like']);
    }
}
