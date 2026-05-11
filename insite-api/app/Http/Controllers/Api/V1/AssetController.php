<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\Data\CoinGeckoService;
use App\Services\Market\AssetPriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function __construct(
        protected AssetPriceService $assetPriceService,
        protected CoinGeckoService $coinGecko,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Asset::query()
            ->where('is_active', true)
            ->orderBy('symbol');

        if ($type = $request->query('asset_type')) {
            $query->where('asset_type', $type);
        }

        $paginator = $query->paginate(min((int) $request->query('per_page', 20), 100));

        $paginator->getCollection()->transform(function (Asset $asset) {
            $live = $this->assetPriceService->getLivePayload($asset->symbol);

            return [
                'id' => $asset->id,
                'symbol' => $asset->symbol,
                'name' => $asset->name,
                'asset_type' => $asset->asset_type,
                'currency' => $asset->currency,
                'logo_url' => $asset->logo_url,
                'live' => $live,
            ];
        });

        return response()->json($paginator);
    }

    public function show(string $symbol): JsonResponse
    {
        $asset = Asset::query()
            ->where('symbol', strtoupper($symbol))
            ->where('is_active', true)
            ->with('metric')
            ->firstOrFail();

        $live = $this->assetPriceService->getLivePayload($asset->symbol);

        return response()->json([
            'asset' => [
                'id' => $asset->id,
                'symbol' => $asset->symbol,
                'name' => $asset->name,
                'asset_type' => $asset->asset_type,
                'exchange' => $asset->exchange,
                'currency' => $asset->currency,
                'description' => $asset->description,
                'logo_url' => $asset->logo_url,
                'coingecko_id' => $asset->coingecko_id,
                'polygon_ticker' => $asset->polygon_ticker,
                'oanda_instrument' => $asset->oanda_instrument,
            ],
            'live' => $live,
            'metrics' => $asset->metric,
        ]);
    }

    public function prices(Request $request, string $symbol): JsonResponse
    {
        $asset = Asset::query()
            ->where('symbol', strtoupper($symbol))
            ->where('is_active', true)
            ->firstOrFail();

        $timeframe = $request->query('tf', '1d');

        if ($timeframe === '1d' && $asset->asset_type === 'crypto' && $asset->coingecko_id) {
            $days = min(max((int) $request->query('days', 7), 1), 90);
            $chart = $this->coinGecko->marketChartUsd($asset->coingecko_id, $days);
            if ($chart !== null) {
                $data = collect($chart)->map(function (array $row) {
                    return [
                        'recorded_at' => \Carbon\Carbon::createFromTimestamp($row['timestamp'], 'UTC')->toIso8601String(),
                        'open' => $row['price'],
                        'high' => $row['price'],
                        'low' => $row['price'],
                        'close' => $row['price'],
                        'volume' => 0,
                    ];
                })->values()->all();

                return response()->json([
                    'symbol' => $asset->symbol,
                    'timeframe' => $timeframe,
                    'source' => 'coingecko',
                    'data' => $data,
                ]);
            }
        }

        $q = $asset->assetPrices()
            ->where('timeframe', $timeframe)
            ->orderBy('recorded_at');

        if ($from = $request->query('from')) {
            $q->where('recorded_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $q->where('recorded_at', '<=', $to);
        }

        $rows = $q->limit(500)->get(['recorded_at', 'open', 'high', 'low', 'close', 'volume']);

        return response()->json([
            'symbol' => $asset->symbol,
            'timeframe' => $timeframe,
            'source' => 'database',
            'data' => $rows->map(fn ($r) => [
                'recorded_at' => $r->recorded_at->toIso8601String(),
                'open' => (float) $r->open,
                'high' => (float) $r->high,
                'low' => (float) $r->low,
                'close' => (float) $r->close,
                'volume' => (float) $r->volume,
            ]),
        ]);
    }

    public function metrics(string $symbol): JsonResponse
    {
        $asset = Asset::query()
            ->where('symbol', strtoupper($symbol))
            ->where('is_active', true)
            ->with('metric')
            ->firstOrFail();

        return response()->json([
            'symbol' => $asset->symbol,
            'metrics' => $asset->metric,
        ]);
    }

    public function publicPrice(string $symbol): JsonResponse
    {
        $symbolU = strtoupper($symbol);
        $live = $this->assetPriceService->getLivePayload($symbolU);

        if ($live === null) {
            $asset = Asset::query()->where('symbol', $symbolU)->first();
            if ($asset) {
                $last = $asset->assetPrices()
                    ->where('timeframe', '1d')
                    ->orderByDesc('recorded_at')
                    ->first();
                if ($last) {
                    $live = [
                        'symbol' => $symbolU,
                        'price' => (float) $last->close,
                        'change_24h' => null,
                        'currency' => $asset->currency,
                        'updated_at' => $last->updated_at?->toIso8601String(),
                    ];
                }
            }
        }

        if ($live === null) {
            return response()->json(['message' => 'Price not available'], 404);
        }

        return response()->json($live);
    }
}
