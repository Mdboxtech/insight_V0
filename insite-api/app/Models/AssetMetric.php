<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMetric extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'asset_id',
        'market_cap',
        'volume_24h',
        'circulating_supply',
        'high_52w',
        'low_52w',
        'pe_ratio',
        'dividend_yield',
        'beta',
        'avg_volume_30d',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
