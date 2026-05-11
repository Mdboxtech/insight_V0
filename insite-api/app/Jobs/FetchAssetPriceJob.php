<?php

namespace App\Jobs;

use App\Models\Asset;
use App\Services\Market\AssetPriceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchAssetPriceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $assetId,
    ) {
        $this->onQueue('prices');
    }

    public function handle(AssetPriceService $service): void
    {
        $asset = Asset::query()->find($this->assetId);
        if ($asset && $asset->is_active) {
            $service->syncAsset($asset);
        }
    }
}
