<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AccidentReport extends Model
{
    use HasFactory;

    public const CLASSIFICATIONS = [
        'workplace_incident' => 'Workplace Incident (Kecelakaan di Tempat Kerja)',
        'commuting_accident' => 'Commuting Accident (Kecelakaan Perjalanan / Lalu Lintas)',
    ];

    public const CATEGORIES = [
        'fatality' => [
            'label' => 'Fatality',
            'description' => 'Kematian / Cacat Permanen',
        ],
        'lti' => [
            'label' => 'Lost Time Injury (LTI)',
            'description' => 'Pekerja tidak masuk di hari berikutnya',
        ],
        'mtc' => [
            'label' => 'Medical Treatment Case (MTC)',
            'description' => 'Pekerja melanjutkan pekerjaan setelah perawatan medis',
        ],
        'fac' => [
            'label' => 'First Aids Case (FAC)',
            'description' => 'Hanya membutuhkan obat / pertolongan pertama P3K',
        ],
        'nearmiss' => [
            'label' => 'Nearmiss',
            'description' => 'Hampir menyebabkan kecelakaan kerja',
        ],
        'property_damage' => [
            'label' => 'Property Damage',
            'description' => 'Kerusakan kendaraan, mesin, atau aset perusahaan',
        ],
    ];

    public const GENDERS = [
        'laki_laki' => 'Laki-laki',
        'perempuan' => 'Perempuan',
    ];

    public const EMPLOYMENT_STATUSES = [
        'tetap' => 'Karyawan Tetap (PKWTT)',
        'kontrak' => 'Karyawan Kontrak (PKWT)',
        'outsourcing' => 'Outsourcing / Subkontraktor',
        'magang' => 'Magang / PKL / Harian',
    ];

    public const SHIFTS = ['I', 'II', 'III', 'NS'];

    public const LOST_TIME_UNITS = [
        'jam' => 'Jam',
        'hari' => 'Hari',
    ];

    public const P2K3_CONTACTS = [
        ['name' => 'Roni Soebagja', 'phone' => '0858-9219-1503'],
        ['name' => 'Sabik Kurniawan', 'phone' => '0857-1798-4047'],
    ];

    protected $fillable = [
        'report_number',
        'safety_incident_id',
        'accident_classification',
        'accident_category',
        'victim_name',
        'victim_birth_date',
        'victim_gender',
        'department_id',
        'victim_position',
        'employment_status',
        'area_location',
        'incident_date',
        'incident_time',
        'shift',
        'injured_body_part',
        'using_ppe',
        'no_ppe_reason',
        'lost_time_value',
        'lost_time_unit',
        'damaged_property',
        'estimated_loss',
        'chronology_and_root_cause',
        'corrective_action',
        'preventive_action',
        'witness_1',
        'witness_2',
        'witness_3',
        'photo_path',
        'photo_paths',
        'report_city',
        'report_date',
        'reporter_name',
        'supervisor_name',
        'p2k3_reviewer_name',
        'created_by',
        'updated_by',
    ];

    protected $appends = [
        'photo_url',
        'photo_urls',
        'classification_label',
        'category_label',
        'gender_label',
        'employment_status_label',
        'formatted_incident_time',
    ];

    protected function casts(): array
    {
        return [
            'victim_birth_date' => 'date:Y-m-d',
            'incident_date' => 'date:Y-m-d',
            'report_date' => 'date:Y-m-d',
            'using_ppe' => 'boolean',
            'lost_time_value' => 'decimal:2',
            'estimated_loss' => 'decimal:2',
            'photo_paths' => 'array',
        ];
    }

    public static function generateReportNumber(?Carbon $date = null): string
    {
        $date = $date ?: now();
        $prefix = sprintf('LKK/BM/%s/%s/', $date->format('Y'), $date->format('m'));

        $latest = self::query()
            ->where('report_number', 'like', $prefix.'%')
            ->orderByDesc('report_number')
            ->value('report_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('/', $latest);
            $lastNum = (int) end($parts);
            $nextSeq = $lastNum + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function safetyIncident(): BelongsTo
    {
        return $this->belongsTo(SafetyIncident::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Kembalikan seluruh path relatif foto bukti pada disk public.
     *
     * @return array<int, string>
     */
    public function getAllPhotoPathsAttribute(): array
    {
        $paths = is_array($this->photo_paths) ? array_values(array_filter($this->photo_paths)) : [];

        if (empty($paths) && ! empty($this->photo_path)) {
            $paths = [$this->photo_path];
        }

        return $paths;
    }

    /**
     * Kembalikan seluruh URL publik foto bukti.
     *
     * @return array<int, string>
     */
    public function getPhotoUrlsAttribute(): array
    {
        return array_map(
            fn (string $path) => Storage::disk('public')->url($path),
            $this->all_photo_paths
        );
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_urls[0] ?? null;
    }

    public function getClassificationLabelAttribute(): string
    {
        return self::CLASSIFICATIONS[$this->accident_classification] ?? (string) $this->accident_classification;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->accident_category]['label'] ?? (string) $this->accident_category;
    }

    public function getCategoryDescriptionAttribute(): string
    {
        return self::CATEGORIES[$this->accident_category]['description'] ?? '';
    }

    public function getGenderLabelAttribute(): string
    {
        return self::GENDERS[$this->victim_gender] ?? (string) $this->victim_gender;
    }

    public function getEmploymentStatusLabelAttribute(): string
    {
        if (empty($this->employment_status)) {
            return 'Belum Diisi';
        }

        return self::EMPLOYMENT_STATUSES[$this->employment_status] ?? (string) $this->employment_status;
    }

    public function getFormattedIncidentTimeAttribute(): string
    {
        if (empty($this->incident_time)) {
            return '-';
        }

        return substr((string) $this->incident_time, 0, 5);
    }

    public function getFormattedEstimatedLossAttribute(): string
    {
        if ($this->estimated_loss === null) {
            return '-';
        }

        return 'Rp '.number_format((float) $this->estimated_loss, 0, ',', '.');
    }

    public function getFormattedLostTimeAttribute(): string
    {
        if ($this->lost_time_value === null) {
            return '-';
        }

        $num = rtrim(rtrim(number_format((float) $this->lost_time_value, 2, ',', '.'), '0'), ',');
        $unit = self::LOST_TIME_UNITS[$this->lost_time_unit] ?? $this->lost_time_unit ?? '';

        return trim("{$num} {$unit}");
    }
}
