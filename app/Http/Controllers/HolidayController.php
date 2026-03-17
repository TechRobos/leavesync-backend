<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class HolidayController extends Controller
{
    public function index(Request $request)
{
    $year = $request->query('year', now()->year);
    $country = "MY";

    return Cache::remember(
        "holidays_{$country}_{$year}",
        now()->addDays(365),
        function () use ($year, $country) {
            $response = Http::get(
                "https://date.nager.at/api/v3/PublicHolidays/{$year}/{$country}"
            );

            if (!$response->successful()) return [];

            return collect($response->json())->map(function ($item) {
                return [
                    'date' => $item['date'],
                    'name' => $item['name'],
                ];
            })->values();
        }
    );
}
}
