<?php

namespace App\Http\Controllers;

use App\Services\WeahunterWeather;
use Illuminate\Http\JsonResponse;
use Throwable;

class WeatherController extends Controller
{
    public function __invoke(WeahunterWeather $weather): JsonResponse
    {
        try {
            $snapshot = $weather->get();
        } catch (Throwable) {
            $snapshot = null;
        }

        if ($snapshot === null) {
            return response()->json([
                'available' => false,
                'message' => 'تعذر تحديث الطقس مؤقتًا. ستتم المحاولة تلقائيًا.',
            ], 503, ['Cache-Control' => 'private, no-store', 'Retry-After' => '60']);
        }

        return response()->json(['available' => true] + $snapshot, 200, ['Cache-Control' => 'private, no-store']);
    }
}
