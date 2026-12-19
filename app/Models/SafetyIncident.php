<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SafetyIncident extends Model
{
    use HasFactory;

    public const K3_CATEGORIES = [
        'fatality' => 'Fatality',
        'lti' => 'Lost Time Injury (LTI)',
        'mtc' => 'Medical Treatment Case (MTC)',
        'fac' => 'First Aids Case (FAC)',
        'nearmiss' => 'Nearmiss',
        'property_damage' => 'Property Damage',
    ];

    protected $fillable = [
        'safety_record_id',
        'incident_time',
        'category',
        'k3_category',
        'location',
        'notes',
        'photo_path',
        'created_by',
        'updated_by',
    ];

    protected $appends = [
        'photo_url',
        'category_label',
        'category_alert_label',
        'k3_category_label',
        'formatted_time',
    ];

    protected static function booted(): void
    {
        static::saved(function (SafetyIncident $incident) {
            $incident->safetyRecord()->first()?->recalculateOverallStatus($incident->updated_by ?: $incident->created_by);
        });

        static::deleted(function (SafetyIncident $incident) {
            $incident->safetyRecord()->first()?->recalculateOverallStatus();
        });
    }

    public function safetyRecord(): BelongsTo
    {
        return $this->belongsTo(SafetyRecord::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isK3Issue(): bool
    {
        return $this->category === SafetyRecord::STATUS_K3_ISSUE;
    }

    public function isEnvIssue(): bool
    {
        return $this->category === SafetyRecord::STATUS_ENV_ISSUE;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    public function getCategoryLabelAttribute(): string
    {
        return SafetyRecord::STATUS_META[$this->category]['label'] ?? $this->category;
    }

    public function getCategoryAlertLabelAttribute(): string
    {
        $base = SafetyRecord::STATUS_META[$this->category]['short_label'] ?? $this->category;

        if ($this->isK3Issue() && $this->k3_category_label) {
            return "{$base} ({$this->k3_category_label})";
        }

        return $base;
    }

    public function getK3CategoryLabelAttribute(): ?string
    {
        if (empty($this->k3_category)) {
            return null;
        }

        return self::K3_CATEGORIES[$this->k3_category] ?? $this->k3_category;
    }

    public function getFormattedTimeAttribute(): ?string
    {
        if (empty($this->incident_time)) {
            return null;
        }

        return substr((string) $this->incident_time, 0, 5);
    }

    public function scopeForCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }
}
