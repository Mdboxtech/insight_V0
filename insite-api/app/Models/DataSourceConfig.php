<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataSourceConfig extends Model
{
    protected $fillable = [
        'provider',
        'api_key',
        'api_base_url',
        'rate_limit_per_min',
        'is_active',
        'last_successful_fetch',
        'error_count',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_successful_fetch' => 'datetime',
            'api_key' => 'encrypted',
        ];
    }
}
