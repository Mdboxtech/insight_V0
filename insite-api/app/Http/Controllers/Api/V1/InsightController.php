<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiInsight;
use App\Models\Asset;
use App\Services\Ai\AssetInsightService;
use Illuminate\Http\JsonResponse;

class InsightController extends Controller
{
    public function __construct(
        protected AssetInsightService $insightService,
    ) {}

    public function show(string $symbol): JsonResponse
    {
        $asset = Asset::query()
            ->where('symbol', strtoupper($symbol))
            ->where('is_active', true)
            ->firstOrFail();

        $insight = $this->insightService->latestValid($asset);

        if ($insight === null) {
            return response()->json([
                'data' => null,
                'asset_id' => $asset->id,
            ]);
        }

        return response()->json([
            'data' => $this->transform($insight),
            'asset_id' => $asset->id,
        ]);
    }

    public function refresh(string $symbol): JsonResponse
    {
        $asset = Asset::query()
            ->where('symbol', strtoupper($symbol))
            ->where('is_active', true)
            ->firstOrFail();

        $insight = $this->insightService->generateAndStore($asset);

        return response()->json([
            'data' => $this->transform($insight),
            'asset_id' => $asset->id,
        ]);
    }

    private function transform(AiInsight $insight): array
    {
        return [
            'id' => $insight->id,
            'provider' => $insight->provider,
            'model_used' => $insight->model_used,
            'content' => $insight->content,
            'sentiment_score' => $insight->sentiment_score !== null ? (float) $insight->sentiment_score : null,
            'sentiment_label' => $insight->sentiment_label,
            'tags' => $insight->tags,
            'created_at' => $insight->created_at?->toIso8601String(),
            'expires_at' => $insight->expires_at?->toIso8601String(),
            'mode' => $insight->provider === 'stub' ? 'stub' : 'llm',
        ];
    }
}
