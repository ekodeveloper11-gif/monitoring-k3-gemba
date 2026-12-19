<?php

namespace App\Http\Requests;

use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SafetyIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        /** @var SafetyIncident|null $incident */
        $incident = $this->route('safetyIncident');
        if ($incident) {
            $incident->loadMissing('safetyRecord');

            return $user->canEditDepartment($incident->safetyRecord?->department_id);
        }

        return $user->canEditDepartment((int) $this->input('department_id'));
    }

    public function rules(): array
    {
        /** @var SafetyIncident|null $incident */
        $incident = $this->route('safetyIncident');
        $isUpdating = $incident !== null;

        $rules = [
            'incident_time' => ['nullable', 'date_format:H:i'],
            'category' => ['required', Rule::in([
                SafetyRecord::STATUS_ENV_ISSUE,
                SafetyRecord::STATUS_K3_ISSUE,
            ])],
            'k3_category' => [
                'nullable',
                'required_if:category,'.SafetyRecord::STATUS_K3_ISSUE,
                Rule::in(array_keys(SafetyIncident::K3_CATEGORIES)),
            ],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['required', 'string', 'max:2000'],
            'photo' => [
                $isUpdating && ! empty($incident->photo_path) ? 'nullable' : 'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:5120',
            ],
        ];

        if (! $isUpdating) {
            $rules['department_id'] = ['required', 'integer', 'exists:departments,id'];
            $rules['record_date'] = ['required', 'date_format:Y-m-d'];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('incident_time')) {
            $raw = trim((string) $this->input('incident_time'));
            // Normalisasi HH:MM:SS -> HH:MM jika dikirim dari browser tertentu
            if (strlen($raw) >= 5) {
                $this->merge(['incident_time' => substr($raw, 0, 5)]);
            }
        }

        if ($this->input('category') !== SafetyRecord::STATUS_K3_ISSUE) {
            $this->merge(['k3_category' => null]);
        }
    }

    public function messages(): array
    {
        return [
            'department_id.required' => 'Departemen wajib dipilih.',
            'department_id.exists' => 'Departemen tidak valid.',
            'record_date.required' => 'Tanggal kejadian wajib diisi.',
            'record_date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'incident_time.date_format' => 'Format jam kejadian harus HH:MM (contoh: 14:30).',
            'category.required' => 'Kategori kejadian wajib dipilih (Isu Lingkungan atau Isu K3).',
            'category.in' => 'Kategori kejadian harus Isu Lingkungan (Oranye) atau Isu K3 (Merah).',
            'k3_category.required_if' => 'Kategori kecelakaan K3 (tingkat keparahan) wajib dipilih saat melaporkan Isu K3.',
            'k3_category.in' => 'Kategori kecelakaan K3 yang dipilih tidak valid.',
            'location.max' => 'Lokasi maksimal 150 karakter.',
            'notes.required' => 'Catatan / kronologi kejadian wajib diisi.',
            'notes.max' => 'Catatan kejadian maksimal 2000 karakter.',
            'photo.required' => 'Foto bukti WAJIB dilampirkan untuk setiap kejadian K3 atau Lingkungan.',
            'photo.image' => 'File lampiran harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }

    protected function failedAuthorization()
    {
        abort(403, 'Anda hanya dapat mengelola kejadian untuk departemen yang di-assign ke akun Anda.');
    }
}
