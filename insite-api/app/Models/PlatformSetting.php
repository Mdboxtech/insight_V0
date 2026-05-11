<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'description',
        'is_sensitive',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
            'is_sensitive' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }
}
