<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafetyStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'color_hex',
        'description',
        'requires_photo',
        'triggers_notification',
        'priority',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_photo' => 'boolean',
            'triggers_notification' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
