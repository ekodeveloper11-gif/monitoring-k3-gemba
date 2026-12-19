<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GembaWalkResult extends Model
{
    public const RESULT_OK = 'ok';

    public const RESULT_NOT_OK = 'not_ok';

    public const RESULT_NA = 'na';

    public const RESULTS = [
        self::RESULT_OK => 'OK',
        self::RESULT_NOT_OK => 'NOT OK',
        self::RESULT_NA => 'N/A',
    ];

    public const CORRECTIVE_OPEN = 'open';

    public const CORRECTIVE_IN_PROGRESS = 'in_progress';

    public const CORRECTIVE_CLOSED = 'closed';

    public const CORRECTIVE_APPROVED = 'approved';

    public const CORRECTIVE_STATUSES = [
        self::CORRECTIVE_OPEN => 'Open',
        self::CORRECTIVE_IN_PROGRESS => 'In Progress',
        self::CORRECTIVE_CLOSED => 'Menunggu Approval',
        self::CORRECTIVE_APPROVED => 'Approved',
    ];

    public const CORRECTIVE_EDITABLE_STATUSES = [
        self::CORRECTIVE_OPEN => 'Open',
        self::CORRECTIVE_IN_PROGRESS => 'In Progress',
        self::CORRECTIVE_CLOSED => 'Selesai (Menunggu Approval)',
    ];

    protected $fillable = [
        'gemba_walk_id',
        'inspection_template_id',
        'inspection_template_item_id',
        'result',
        'finding_notes',
        'photo_paths',
        'pic_user_id',
        'target_date',
        'corrective_action',
        'corrective_photo_paths',
        'corrective_status',
        'corrective_updated_by',
        'corrective_completed_at',
        'corrective_approved_by',
        'corrective_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'photo_paths' => 'array',
            'corrective_photo_paths' => 'array',
            'target_date' => 'date',
            'corrective_completed_at' => 'datetime',
            'corrective_approved_at' => 'datetime',
        ];
    }

    public function gembaWalk(): BelongsTo
    {
        return $this->belongsTo(GembaWalk::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InspectionTemplate::class, 'inspection_template_id');
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(InspectionTemplateItem::class, 'inspection_template_item_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function correctiveApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrective_approved_by');
    }

    public function correctiveUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrective_updated_by');
    }

    public function getCorrectiveStatusLabelAttribute(): string
    {
        return self::CORRECTIVE_STATUSES[$this->corrective_status ?? 'open'] ?? 'Open';
    }

    /**
     * @return array<int, string>
     */
    public function getCorrectivePhotoUrlsAttribute(): array
    {
        $paths = is_array($this->corrective_photo_paths) ? $this->corrective_photo_paths : [];

        return array_values(array_map(
            fn (string $p) => Storage::disk('public')->url($p),
            array_filter($paths)
        ));
    }

    public function getResultLabelAttribute(): string
    {
        return self::RESULTS[$this->result ?? ''] ?? strtoupper((string) $this->result);
    }

    /**
     * @return array<int, string>
     */
    public function getPhotoUrlsAttribute(): array
    {
        $paths = is_array($this->photo_paths) ? $this->photo_paths : [];

        return array_values(array_map(
            fn (string $p) => Storage::disk('public')->url($p),
            array_filter($paths)
        ));
    }
}
