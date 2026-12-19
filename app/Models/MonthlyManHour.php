<?php

namespace App\Models;

use App\Http\Controllers\CalendarController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyManHour extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'month',
        'department_id',
        'total_employees',
        'total_man_hours',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'total_employees' => 'integer',
            'total_man_hours' => 'decimal:2',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getMonthNameAttribute(): string
    {
        return CalendarController::indonesianMonths()[$this->month] ?? (string) $this->month;
    }

    public function getScopeLabelAttribute(): string
    {
        return $this->department
            ? "{$this->department->code} — {$this->department->name}"
            : 'Total Perusahaan (Semua Dept)';
    }
}
