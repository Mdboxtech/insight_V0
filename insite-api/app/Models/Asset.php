<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Scout\Searchable;

class Asset extends Model
{
    use Searchable;

    protected $fillable = [
        'symbol',
        'name',
        'asset_type',
        'exchange',
        'currency',
        'description',
        'logo_url',
        'coingecko_id',
        'polygon_ticker',
        'oanda_instrument',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function assetPrices(): HasMany
    {
        return $this->hasMany(AssetPrice::class);
    }

    public function metric(): HasOne
    {
        return $this->hasOne(AssetMetric::class);
    }

    /**
     * @return HasMany<AiInsight, $this>
     */
    public function insights(): HasMany
    {
        return $this->hasMany(AiInsight::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'symbol' => $this->symbol,
            'name' => $this->name,
            'asset_type' => $this->asset_type,
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_active;
    }
}
