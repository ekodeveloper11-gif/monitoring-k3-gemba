<?php

namespace App\Http\Requests;

use App\Models\AccidentReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccidentReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        /** @var AccidentReport|null $existing */
        $existing = $this->route('accidentReport');
        if ($existing && ! $user->canEditDepartment($existing->department_id)) {
            return false;
        }

        $targetDeptId = $user->isPic()
            ? $user->department_id
            : (int) $this->input('department_id');

        return $user->canEditDepartment($targetDeptId);
    }

    public function rules(): array
    {
        /** @var AccidentReport|null $existing */
        $existing = $this->route('accidentReport');

        return [
            'report_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('accident_reports', 'report_number')->ignore($existing?->id),
            ],
            'safety_incident_id' => ['nullable', 'integer', 'exists:safety_incidents,id'],

            // A. Klasifikasi
            'accident_classification' => ['required', Rule::in(array_keys(AccidentReport::CLASSIFICATIONS))],

            // B. Kategori
            'accident_category' => ['required', Rule::in(array_keys(AccidentReport::CATEGORIES))],

            // C. Tenaga Kerja Penderita
            'victim_name' => ['required', 'string', 'max:150'],
            'victim_birth_date' => ['nullable', 'date'],
            'victim_gender' => ['required', Rule::in(array_keys(AccidentReport::GENDERS))],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'victim_position' => ['required', 'string', 'max:120'],
            'employment_status' => ['nullable', Rule::in(array_keys(AccidentReport::EMPLOYMENT_STATUSES))],

            // D. Tempat & Waktu
            'area_location' => ['required', 'string', 'max:200'],
            'incident_date' => ['required', 'date'],
            'incident_time' => ['required', 'date_format:H:i'],
            'shift' => ['nullable', 'string', 'max:30'],
            'injured_body_part' => ['nullable', 'string', 'max:200'],
            'using_ppe' => ['required', 'boolean'],
            'no_ppe_reason' => ['nullable', 'required_if:using_ppe,0', 'string', 'max:255'],
            'lost_time_value' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'lost_time_unit' => ['nullable', 'required_with:lost_time_value', Rule::in(array_keys(AccidentReport::LOST_TIME_UNITS))],
            'damaged_property' => ['nullable', 'string', 'max:255'],
            'estimated_loss' => ['nullable', 'numeric', 'min:0'],

            // E. Kronologi & Penyebab Utama
            'chronology_and_root_cause' => ['required', 'string', 'max:5000'],

            // F. Tindakan Perbaikan & Pencegahan
            'corrective_action' => ['nullable', 'string', 'max:3000'],
            'preventive_action' => ['nullable', 'string', 'max:3000'],

            // G. Saksi
            'witness_1' => ['nullable', 'string', 'max:120'],
            'witness_2' => ['nullable', 'string', 'max:120'],
            'witness_3' => ['nullable', 'string', 'max:120'],

            // Lampiran (mendukung multi-foto `photos[]` dan backward-compatible `photo`) & Pengesahan
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'existing_photos' => ['nullable', 'array'],
            'existing_photos.*' => ['nullable', 'string', 'max:255'],
            'remove_photo' => ['nullable', 'boolean'],
            'report_city' => ['required', 'string', 'max:100'],
            'report_date' => ['required', 'date'],
            'reporter_name' => ['required', 'string', 'max:120'],
            'supervisor_name' => ['nullable', 'string', 'max:120'],
            'p2k3_reviewer_name' => ['nullable', 'string', 'max:120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        $merges = [];

        // PIC hanya diperbolehkan membuat/mengubah laporan pada departemennya sendiri
        if ($user && $user->isPic() && $user->department_id) {
            $merges['department_id'] = $user->department_id;
        }

        if ($this->filled('incident_time')) {
            $rawTime = trim((string) $this->input('incident_time'));
            if (strlen($rawTime) >= 5) {
                $merges['incident_time'] = substr($rawTime, 0, 5);
            }
        }

        if ($this->boolean('using_ppe')) {
            $merges['no_ppe_reason'] = null;
        }

        if ($this->filled('estimated_loss')) {
            $cleaned = preg_replace('/[^0-9.]/', '', str_replace(',', '.', (string) $this->input('estimated_loss')));
            $merges['estimated_loss'] = $cleaned === '' ? null : $cleaned;
        }

        if (! $this->filled('lost_time_value')) {
            $merges['lost_time_value'] = null;
            $merges['lost_time_unit'] = null;
        }

        if (! $this->filled('report_city')) {
            $merges['report_city'] = 'Cikarang';
        }

        if (! empty($merges)) {
            $this->merge($merges);
        }
    }

    public function messages(): array
    {
        return [
            'accident_classification.required' => 'Klasifikasi kecelakaan kerja wajib dipilih.',
            'accident_category.required' => 'Kategori kecelakaan kerja wajib dipilih.',
            'victim_name.required' => 'Nama tenaga kerja penderita wajib diisi.',
            'victim_gender.required' => 'Jenis kelamin korban wajib dipilih.',
            'department_id.required' => 'Departemen wajib dipilih.',
            'victim_position.required' => 'Jabatan korban wajib diisi.',
            'area_location.required' => 'Tempat / area kejadian wajib diisi.',
            'incident_date.required' => 'Tanggal kejadian wajib diisi.',
            'incident_time.required' => 'Jam kejadian wajib diisi.',
            'incident_time.date_format' => 'Format jam kejadian harus HH:MM.',
            'no_ppe_reason.required_if' => 'Alasan tidak memakai APD wajib diisi jika korban tidak memakai APD.',
            'lost_time_unit.required_with' => 'Satuan waktu hilang (Jam/Hari) wajib dipilih jika waktu hilang diisi.',
            'chronology_and_root_cause.required' => 'Kronologi & penyebab utama wajib diisi.',
            'report_city.required' => 'Kota pembuatan laporan wajib diisi.',
            'report_date.required' => 'Tanggal laporan wajib diisi.',
            'reporter_name.required' => 'Nama pelapor wajib diisi.',
            'photo.uploaded' => 'Foto gagal diunggah (kemungkinan ukuran file melebihi batas server 2 MB). Silakan pilih ulang foto.',
            'photo.image' => 'Lampiran harus berupa file gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photos.max' => 'Maksimal 10 foto lampiran per laporan.',
            'photos.*.uploaded' => 'Salah satu foto gagal diunggah (melebihi batas server 2 MB). Silakan pilih ulang foto.',
            'photos.*.image' => 'Semua lampiran foto harus berupa file gambar.',
            'photos.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran masing-masing foto maksimal 5 MB.',
        ];
    }

    protected function failedAuthorization()
    {
        abort(403, 'Anda hanya dapat membuat atau mengubah Laporan Kecelakaan Kerja untuk departemen Anda.');
    }
}
