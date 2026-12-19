<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GembaSchedule extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_PENDING => 'Belum Gemba',
        self::STATUS_COMPLETED => 'Sudah Gemba',
    ];

    protected $fillable = [
        'year',
        'month',
        'auditor_id',
        'gemba_location_id',
        'category',
        'inspection_template_id',
        'gemba_walk_id',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
        ];
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(GembaLocation::class, 'gemba_location_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InspectionTemplate::class, 'inspection_template_id');
    }

    public function gembaWalk(): BelongsTo
    {
        return $this->belongsTo(GembaWalk::class, 'gemba_walk_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return GembaWalk::CATEGORIES[$this->category ?? GembaWalk::CATEGORY_K3] ?? 'Gemba K3';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? 'Belum Gemba';
    }
}
