<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiInsight extends Model
{
    protected $fillable = [
        'asset_id',
        'provider',
        'model_used',
        'prompt_hash',
        'content',
        'sentiment_score',
        'sentiment_label',
        'tags',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'sentiment_score' => 'decimal:3',
            'expires_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
