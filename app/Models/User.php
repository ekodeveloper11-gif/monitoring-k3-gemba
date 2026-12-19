<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PIC = 'pic';
    public const ROLE_VIEWER = 'viewer';
    public const ROLE_AUDITOR = 'auditor';

    public const SYSTEM_ADMIN_EMAIL = 'admin@bevananda.co.id';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin / MR',
        self::ROLE_PIC => 'PIC Departemen',
        self::ROLE_VIEWER => 'Viewer / Manajemen',
        self::ROLE_AUDITOR => 'Auditor (Gemba Walk)',
    ];

    protected $fillable = [
        'name',
        'nik',
        'email',
        'phone',
        'password',
        'department_id',
        'home_gemba_location_id',
        'role',
        'receive_notifications',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'receive_notifications' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function homeLocation(): BelongsTo
    {
        return $this->belongsTo(GembaLocation::class, 'home_gemba_location_id');
    }

    public function picLocations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(GembaLocation::class, 'gemba_location_user');
    }

    public function createdSafetyRecords(): HasMany
    {
        return $this->hasMany(SafetyRecord::class, 'created_by');
    }

    public function updatedSafetyRecords(): HasMany
    {
        return $this->hasMany(SafetyRecord::class, 'updated_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPic(): bool
    {
        return $this->role === self::ROLE_PIC;
    }

    public function isViewer(): bool
    {
        return $this->role === self::ROLE_VIEWER;
    }

    public function isAuditor(): bool
    {
        return $this->role === self::ROLE_AUDITOR;
    }

    /**
     * Cek apakah user berhak mengelola Input Man-Hours (hanya Admin / MR atau Departemen HR).
     */
    public function canManageManHours(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $this->loadMissing('department');

        return strtoupper((string) $this->department?->code) === 'HR';
    }

    /**
     * Cek apakah user berhak mengisi / mengedit / menghapus catatan pada departemen tertentu.
     */
    public function canEditDepartment(?int $departmentId): bool
    {
        if (! $this->is_active || ! $departmentId) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isPic()) {
            return (int) $this->department_id === (int) $departmentId;
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return strtolower((string) $this->email) === self::SYSTEM_ADMIN_EMAIL;
    }

    public function getRoleLabelAttribute(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Super Admin';
        }

        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    /**
     * Normalisasi nomor WhatsApp ke format 628xxx.
     */
    public function routeNotificationForWhatsApp(): ?string
    {
        if (empty($this->phone)) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $this->phone);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits ?: null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeNotificationSubscribers(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('receive_notifications', true);
    }
}
