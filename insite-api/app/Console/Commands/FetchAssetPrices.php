<?php

namespace App\Console\Commands;

use App\Jobs\FetchAssetPriceJob;
use App\Models\Asset;
use Illuminate\Console\Command;

class FetchAssetPrices extends Command
{
    protected $signature = 'insite:fetch-asset-prices';

    protected $description = 'Fetch and cache prices for all active assets';

    public function handle(): int
    {
        $count = 0;
        Asset::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->each(function (Asset $asset) use (&$count) {
                FetchAssetPriceJob::dispatchSync($asset->id);
                $count++;
            });

        $this->info("Synced {$count} assets.");

        return self::SUCCESS;
    }
}
