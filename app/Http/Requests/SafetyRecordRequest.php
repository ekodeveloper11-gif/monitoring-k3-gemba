<?php

namespace App\Http\Requests;

use App\Models\SafetyRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SafetyRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $departmentId = (int) $this->input('department_id');

        return $user->canEditDepartment($departmentId);
    }

    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'record_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in([SafetyRecord::STATUS_OK])],
            'overall_status' => ['nullable', Rule::in([SafetyRecord::STATUS_OK])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'remove_photo' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'department_id.required' => 'Departemen wajib dipilih.',
            'department_id.exists' => 'Departemen tidak valid.',
            'record_date.required' => 'Tanggal catatan wajib diisi.',
            'record_date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'status.in' => 'Status harian manual hanya untuk OK / Aman. Gunakan form Kejadian untuk mencatat Isu Lingkungan/K3.',
            'overall_status.in' => 'Status harian manual hanya untuk OK / Aman. Gunakan form Kejadian untuk mencatat Isu Lingkungan/K3.',
            'photo.image' => 'File lampiran harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }

    protected function failedAuthorization()
    {
        abort(403, 'Anda hanya dapat mengubah catatan untuk departemen yang di-assign ke akun Anda.');
    }
}
