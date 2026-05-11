<?php

namespace App\Services\Data;

use Illuminate\Support\Facades\Http;

class ForexSpotService
{
    /** EUR/USD quote as USD per 1 EUR. @return array{price: float, change_24h: ?float}|null */
    public function eurUsd(): ?array
    {
        $res = Http::timeout(15)
            ->acceptJson()
            ->get('https://api.exchangerate.host/latest', [
                'base' => 'EUR',
                'symbols' => 'USD',
            ]);

        if (! $res->successful()) {
            return null;
        }

        $rate = $res->json('rates.USD');
        if ($rate === null || $rate === '') {
            return null;
        }

        return [
            'price' => (float) $rate,
            'change_24h' => null,
        ];
    }
}
