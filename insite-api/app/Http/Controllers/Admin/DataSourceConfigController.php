<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDataSourceConfigRequest;
use App\Models\DataSourceConfig;
use Illuminate\Http\JsonResponse;

class DataSourceConfigController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = DataSourceConfig::query()->orderBy('provider')->get();

        return response()->json([
            'data' => $rows->map(fn (DataSourceConfig $c) => $this->serialize($c))->all(),
        ]);
    }

    public function update(UpdateDataSourceConfigRequest $request, DataSourceConfig $data_source_config): JsonResponse
    {
        $data = $request->validated();

        if (! array_key_exists('api_key', $data)) {
            unset($data['api_key']);
        } elseif ($data['api_key'] === '' || $data['api_key'] === null) {
            $data['api_key'] = null;
        }

        $data_source_config->fill($data);
        $data_source_config->save();

        return response()->json([
            'data' => $this->serialize($data_source_config->fresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(DataSourceConfig $c): array
    {
        $hasKey = $c->api_key !== null && $c->api_key !== '';

        return [
            'id' => $c->id,
            'provider' => $c->provider,
            'has_api_key' => $hasKey,
            'api_base_url' => $c->api_base_url,
            'rate_limit_per_min' => (int) $c->rate_limit_per_min,
            'is_active' => (bool) $c->is_active,
            'last_successful_fetch' => $c->last_successful_fetch?->toIso8601String(),
            'error_count' => (int) $c->error_count,
        ];
    }
}
