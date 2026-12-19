<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class SafetyRecord extends Model
{
    use HasFactory;

    public const STATUS_OK = 'ok';
    public const STATUS_ENV_ISSUE = 'env_issue';
    public const STATUS_K3_ISSUE = 'k3_issue';

    public const ISSUE_STATUSES = [
        self::STATUS_ENV_ISSUE,
        self::STATUS_K3_ISSUE,
    ];

    public const STATUS_META = [
        self::STATUS_OK => [
            'label' => 'OK / Aman',
            'short_label' => 'Hijau - OK / Aman',
            'color' => 'green',
            'hex' => '#16a34a',
            'requires_photo' => false,
            'triggers_notification' => false,
        ],
        self::STATUS_ENV_ISSUE => [
            'label' => 'Isu Lingkungan',
            'short_label' => 'Oranye - Isu Lingkungan',
            'color' => 'orange',
            'hex' => '#f97316',
            'requires_photo' => true,
            'triggers_notification' => true,
        ],
        self::STATUS_K3_ISSUE => [
            'label' => 'Isu K3',
            'short_label' => 'Merah - Isu K3',
            'color' => 'red',
            'hex' => '#dc2626',
            'requires_photo' => true,
            'triggers_notification' => true,
        ],
    ];

    protected $fillable = [
        'department_id',
        'record_date',
        'overall_status',
        'incidents_count',
        'notes',
        'photo_path',
        'created_by',
        'updated_by',
    ];

    protected $appends = [
        'photo_url',
        'status_label',
        'status_alert_label',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date:Y-m-d',
            'incidents_count' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(SafetyIncident::class)
            ->orderByRaw('CASE WHEN incident_time IS NULL THEN 1 ELSE 0 END')
            ->orderBy('incident_time')
            ->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SafetyRecordLog::class);
    }

    /**
     * Hitung ulang overall_status dan incidents_count berdasarkan daftar safety_incidents terkait:
     * - Minimal 1 k3_issue -> overall_status = k3_issue (Merah)
     * - Else minimal 1 env_issue -> overall_status = env_issue (Oranye)
     * - Else (0 kejadian) -> overall_status = ok (Hijau)
     */
    public function recalculateOverallStatus(?int $actorId = null): self
    {
        $counts = $this->incidents()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $k3Count = (int) ($counts[self::STATUS_K3_ISSUE] ?? 0);
        $envCount = (int) ($counts[self::STATUS_ENV_ISSUE] ?? 0);
        $totalIncidents = $k3Count + $envCount;

        if ($k3Count > 0) {
            $newStatus = self::STATUS_K3_ISSUE;
        } elseif ($envCount > 0) {
            $newStatus = self::STATUS_ENV_ISSUE;
        } else {
            $newStatus = self::STATUS_OK;
        }

        $updates = [
            'overall_status' => $newStatus,
            'incidents_count' => $totalIncidents,
        ];

        if ($actorId) {
            $updates['updated_by'] = $actorId;
        }

        $this->forceFill($updates)->saveQuietly();

        return $this->refresh();
    }

    public function isIssue(): bool
    {
        return in_array($this->overall_status, self::ISSUE_STATUSES, true);
    }

    public function isK3Issue(): bool
    {
        return $this->overall_status === self::STATUS_K3_ISSUE;
    }

    public function isEnvIssue(): bool
    {
        return $this->overall_status === self::STATUS_ENV_ISSUE;
    }

    public function getStatusAttribute(): ?string
    {
        return $this->overall_status;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_META[$this->overall_status]['label'] ?? (string) $this->overall_status;
    }

    public function getStatusAlertLabelAttribute(): string
    {
        return self::STATUS_META[$this->overall_status]['short_label'] ?? (string) $this->overall_status;
    }

    public function scopeIssuesOnly(Builder $query): Builder
    {
        return $query->whereIn('overall_status', self::ISSUE_STATUSES);
    }

    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('record_date', $year)
            ->whereMonth('record_date', $month);
    }
}
