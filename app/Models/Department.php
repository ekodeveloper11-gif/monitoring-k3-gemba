<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'show_in_calendar',
        'show_in_gemba',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_calendar' => 'boolean',
            'show_in_gemba' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function pics(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('role', User::ROLE_PIC)
            ->where('is_active', true);
    }

    public function safetyRecords(): HasMany
    {
        return $this->hasMany(SafetyRecord::class);
    }

    public function safetyRecordLogs(): HasMany
    {
        return $this->hasMany(SafetyRecordLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForCalendar(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('show_in_calendar', true);
    }

    public function scopeForGemba(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('show_in_gemba', true);
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->code} — {$this->name}";
    }
}
