<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiProvider extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'api_key',
        'api_base_url',
        'model_name',
        'is_active',
        'is_default',
        'max_tokens',
        'temperature',
        'cost_per_1k_input_tokens',
        'cost_per_1k_output_tokens',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'api_key' => 'encrypted',
            'temperature' => 'decimal:2',
            'cost_per_1k_input_tokens' => 'decimal:6',
            'cost_per_1k_output_tokens' => 'decimal:6',
        ];
    }
}
