<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiProviderRequest;
use App\Models\AiProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AiProviderController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = AiProvider::query()->orderBy('display_name')->get();

        return response()->json([
            'data' => $rows->map(fn (AiProvider $p) => $this->serialize($p))->all(),
        ]);
    }

    public function update(UpdateAiProviderRequest $request, AiProvider $ai_provider): JsonResponse
    {
        $data = $request->validated();

        if (! array_key_exists('api_key', $data)) {
            unset($data['api_key']);
        } elseif ($data['api_key'] === '' || $data['api_key'] === null) {
            $data['api_key'] = null;
        }

        DB::transaction(function () use ($ai_provider, $data) {
            if (! empty($data['is_default'])) {
                AiProvider::query()
                    ->whereKeyNot($ai_provider->getKey())
                    ->update(['is_default' => false]);
            }

            $ai_provider->fill($data);
            $ai_provider->save();
        });

        return response()->json([
            'data' => $this->serialize($ai_provider->fresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(AiProvider $p): array
    {
        $hasKey = $p->api_key !== null && $p->api_key !== '';

        return [
            'id' => $p->id,
            'name' => $p->name,
            'display_name' => $p->display_name,
            'has_api_key' => $hasKey,
            'api_base_url' => $p->api_base_url,
            'model_name' => $p->model_name,
            'is_active' => (bool) $p->is_active,
            'is_default' => (bool) $p->is_default,
            'max_tokens' => (int) $p->max_tokens,
            'temperature' => (float) $p->temperature,
            'cost_per_1k_input_tokens' => (float) $p->cost_per_1k_input_tokens,
            'cost_per_1k_output_tokens' => (float) $p->cost_per_1k_output_tokens,
        ];
    }
}
