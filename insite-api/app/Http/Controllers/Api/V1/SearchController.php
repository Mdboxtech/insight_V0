<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());
        if (strlen($q) < 1) {
            return response()->json(['data' => []]);
        }

        try {
            $results = Asset::search($q)
                ->query(fn ($builder) => $builder->where('is_active', true))
                ->take(25)
                ->get();
        } catch (\Throwable $e) {
            Log::debug('scout_search_fallback', ['message' => $e->getMessage()]);
            $results = Asset::query()
                ->where('is_active', true)
                ->where(function ($builder) use ($q) {
                    $builder->where('symbol', 'like', '%'.$q.'%')
                        ->orWhere('name', 'like', '%'.$q.'%');
                })
                ->orderBy('symbol')
                ->limit(25)
                ->get();
        }

        return response()->json([
            'data' => $results->map(fn (Asset $a) => [
                'id' => $a->id,
                'symbol' => $a->symbol,
                'name' => $a->name,
                'asset_type' => $a->asset_type,
            ]),
        ]);
    }
}
