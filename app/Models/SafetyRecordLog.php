<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyRecordLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'safety_record_id',
        'department_id',
        'record_date',
        'action',
        'old_status',
        'new_status',
        'old_notes',
        'new_notes',
        'old_photo_path',
        'new_photo_path',
        'user_id',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date:Y-m-d',
            'created_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function safetyRecord(): BelongsTo
    {
        return $this->belongsTo(SafetyRecord::class);
    }
}
