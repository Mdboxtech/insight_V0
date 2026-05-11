<?php

namespace App\Services\Data;

use Illuminate\Support\Facades\Http;

class PolygonService
{
    /** @return array{open: float, high: float, low: float, close: float, volume: float, recorded_at: string}|null */
    public function previousDayBar(string $ticker): ?array
    {
        $key = config('services.polygon.key');
        if (empty($key)) {
            return null;
        }

        $ticker = strtoupper($ticker);
        $res = Http::baseUrl('https://api.polygon.io')
            ->timeout(20)
            ->acceptJson()
            ->get("/v2/aggs/ticker/{$ticker}/prev", [
                'adjusted' => 'true',
                'apiKey' => $key,
            ]);

        if (! $res->successful()) {
            return null;
        }

        $first = $res->json('results.0');
        if (! is_array($first)) {
            return null;
        }

        return [
            'open' => (float) ($first['o'] ?? 0),
            'high' => (float) ($first['h'] ?? 0),
            'low' => (float) ($first['l'] ?? 0),
            'close' => (float) ($first['c'] ?? 0),
            'volume' => (float) ($first['v'] ?? 0),
            'recorded_at' => date('Y-m-d H:i:s', ($first['t'] ?? 0) / 1000),
        ];
    }
}
