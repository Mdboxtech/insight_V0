<?php

namespace App\Services\Market;

use App\Events\PriceUpdated;
use App\Models\Asset;
use App\Models\AssetMetric;
use App\Models\AssetPrice;
use App\Services\Data\CoinGeckoService;
use App\Services\Data\ForexSpotService;
use App\Services\Data\PolygonService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AssetPriceService
{
    public function __construct(
        protected CoinGeckoService $coinGecko,
        protected PolygonService $polygon,
        protected ForexSpotService $forexSpot,
    ) {}

    public function syncAllActive(): void
    {
        Asset::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->each(fn (Asset $asset) => $this->syncAsset($asset));
    }

    public function syncAsset(Asset $asset): void
    {
        try {
            match ($asset->asset_type) {
                'crypto' => $this->syncCrypto($asset),
                'stock' => $this->syncStock($asset),
                'forex' => $this->syncForex($asset),
                default => null,
            };
        } catch (\Throwable $e) {
            Log::warning('asset_price_sync_failed', [
                'symbol' => $asset->symbol,
                'message' => $e->getMessage(),
            ]);
        }
    }

    protected function syncCrypto(Asset $asset): void
    {
        if (! $asset->coingecko_id) {
            return;
        }

        $p = $this->coinGecko->simplePrice($asset->coingecko_id);
        if (! $p || $p['price'] <= 0) {
            return;
        }

        $this->persistSnapshot(
            $asset,
            $p['price'],
            $p['price'],
            $p['price'],
            $p['price'],
            $p['volume_24h'] ?? 0,
            $p['change_24h'] ?? null,
        );

        $this->touchMetrics($asset, [
            'volume_24h' => $p['volume_24h'] ?? null,
        ]);
    }

    protected function syncStock(Asset $asset): void
    {
        if (! $asset->polygon_ticker) {
            return;
        }

        $bar = $this->polygon->previousDayBar($asset->polygon_ticker);
        if (! $bar) {
            return;
        }

        $this->persistSnapshot(
            $asset,
            $bar['open'],
            $bar['high'],
            $bar['low'],
            $bar['close'],
            $bar['volume'],
            null,
            $bar['recorded_at'],
        );
    }

    protected function syncForex(Asset $asset): void
    {
        if (strtoupper($asset->symbol) !== 'EURUSD') {
            return;
        }

        $spot = $this->forexSpot->eurUsd();
        if (! $spot || $spot['price'] <= 0) {
            return;
        }

        $price = $spot['price'];
        $this->persistSnapshot(
            $asset,
            $price,
            $price,
            $price,
            $price,
            0,
            $spot['change_24h'] ?? null,
        );
    }

    protected function persistSnapshot(
        Asset $asset,
        float $open,
        float $high,
        float $low,
        float $close,
        float $volume,
        ?float $change24h,
        ?string $recordedAt = null,
    ): void {
        $recordedAt = $recordedAt
            ? \Carbon\Carbon::parse($recordedAt)->utc()
            : now()->utc();

        $dayStart = $recordedAt->copy()->startOfDay();

        AssetPrice::query()->updateOrCreate(
            [
                'asset_id' => $asset->id,
                'timeframe' => '1d',
                'recorded_at' => $dayStart,
            ],
            [
                'open' => $open,
                'high' => $high,
                'low' => $low,
                'close' => $close,
                'volume' => $volume,
            ],
        );

        $ttl = (int) config('insite.price_cache_ttl_seconds', 60);
        $payload = [
            'symbol' => strtoupper($asset->symbol),
            'price' => $close,
            'change_24h' => $change24h,
            'currency' => $asset->currency,
            'updated_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey($asset->symbol), $payload, $ttl);

        event(new PriceUpdated(
            $asset->symbol,
            $close,
            $change24h,
            $asset->currency,
        ));
    }

    /**
     * @param  array<string, float|null>  $metrics
     */
    protected function touchMetrics(Asset $asset, array $metrics): void
    {
        AssetMetric::query()->updateOrCreate(
            ['asset_id' => $asset->id],
            array_filter([
                'volume_24h' => $metrics['volume_24h'] ?? null,
                'updated_at' => now(),
            ], fn ($v) => $v !== null),
        );
    }

    public function cacheKey(string $symbol): string
    {
        return 'insite:live_price:' . strtoupper($symbol);
    }

    /** @return array<string, mixed>|null */
    public function getLivePayload(string $symbol): ?array
    {
        /** @var array<string, mixed>|null $data */
        $data = Cache::get($this->cacheKey($symbol));

        return is_array($data) ? $data : null;
    }
}
