<?php

namespace App\Services\Data;

use Illuminate\Support\Facades\Http;

class CoinGeckoService
{
    public function __construct(
        protected string $baseUrl = 'https://api.coingecko.com/api/v3',
    ) {}

    /** @return array{price: float, change_24h: ?float, volume_24h: ?float}|null */
    public function simplePrice(string $coinId): ?array
    {
        $res = Http::baseUrl($this->baseUrl)
            ->timeout(20)
            ->acceptJson()
            ->get('/simple/price', [
                'ids' => $coinId,
                'vs_currencies' => 'usd',
                'include_24hr_change' => 'true',
                'include_24hr_vol' => 'true',
            ]);

        if (! $res->successful()) {
            return null;
        }

        $row = $res->json($coinId);
        if (! is_array($row)) {
            return null;
        }

        return [
            'price' => (float) ($row['usd'] ?? 0),
            'change_24h' => isset($row['usd_24h_change']) ? (float) $row['usd_24h_change'] : null,
            'volume_24h' => isset($row['usd_24h_vol']) ? (float) $row['usd_24h_vol'] : null,
        ];
    }

    /**
     * @return list<array{timestamp: int, price: float}>|null
     */
    public function marketChartUsd(string $coinId, int $days = 7): ?array
    {
        $res = Http::baseUrl($this->baseUrl)
            ->timeout(25)
            ->acceptJson()
            ->get("/coins/{$coinId}/market_chart", [
                'vs_currency' => 'usd',
                'days' => $days,
            ]);

        if (! $res->successful()) {
            return null;
        }

        $prices = $res->json('prices');
        if (! is_array($prices)) {
            return null;
        }

        $out = [];
        foreach ($prices as $row) {
            if (! is_array($row) || count($row) < 2) {
                continue;
            }
            $out[] = [
                'timestamp' => (int) round($row[0] / 1000),
                'price' => (float) $row[1],
            ];
        }

        return $out;
    }
}
