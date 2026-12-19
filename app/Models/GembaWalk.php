<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GembaWalk extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
    ];

    public const CATEGORY_K3 = 'k3';

    public const CATEGORY_QUALITY = 'quality';

    public const CATEGORY_ENERGI = 'energi';

    public const CATEGORIES = [
        self::CATEGORY_K3 => 'Gemba K3',
        self::CATEGORY_QUALITY => 'Gemba Quality',
        self::CATEGORY_ENERGI => 'Gemba Energi',
    ];

    protected $fillable = [
        'document_number',
        'category',
        'auditor_id',
        'gemba_location_id',
        'department_id',
        'inspection_date',
        'status',
        'notes',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Generate nomor dokumen otomatis dengan format BM/GEM/0001, BM/GEM/0002, dst.
     */
    public const CATEGORY_PREFIXES = [
        self::CATEGORY_K3 => 'BM/GEM-K3/',
        self::CATEGORY_QUALITY => 'BM/GEM-QA/',
        self::CATEGORY_ENERGI => 'BM/GEM-EN/',
    ];

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category ?? self::CATEGORY_K3] ?? 'Gemba K3';
    }

    public static function generateDocumentNumber(string $category = self::CATEGORY_K3): string
    {
        $prefix = self::CATEGORY_PREFIXES[$category] ?? 'BM/GEM-K3/';
        $existingNumbers = self::query()
            ->where('document_number', 'like', $prefix.'%')
            ->pluck('document_number');

        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            $suffix = substr((string) $num, strlen($prefix));
            if (ctype_digit($suffix)) {
                $maxSeq = max($maxSeq, (int) $suffix);
            }
        }

        return sprintf('%s%04d', $prefix, $maxSeq + 1);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(GembaLocation::class, 'gemba_location_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(GembaWalkResult::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status ?? ''] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
            self::STATUS_PENDING => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300',
            self::STATUS_REJECTED => 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300',
            default => 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
        };
    }
}
