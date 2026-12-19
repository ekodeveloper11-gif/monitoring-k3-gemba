<?php

namespace App\Http\Requests;

use App\Models\MonthlyManHour;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MonthlyManHourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageManHours();
    }

    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:2020,2099'],
            'month' => ['required', 'integer', 'between:1,12'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'total_employees' => ['required', 'integer', 'min:0', 'max:1000000'],
            'total_man_hours' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var MonthlyManHour|null $existing */
            $existing = $this->route('manHour');
            $year = (int) $this->input('year');
            $month = (int) $this->input('month');
            $departmentId = $this->filled('department_id') ? (int) $this->input('department_id') : null;

            $duplicate = MonthlyManHour::query()
                ->where('year', $year)
                ->where('month', $month)
                ->when(
                    $departmentId !== null,
                    fn ($q) => $q->where('department_id', $departmentId),
                    fn ($q) => $q->whereNull('department_id')
                )
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists();

            if ($duplicate) {
                $validator->errors()->add(
                    'month',
                    'Data Man-Hours untuk periode dan cakupan departemen tersebut sudah ada. Silakan edit data yang sudah tercatat.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'year.required' => 'Tahun wajib diisi.',
            'month.required' => 'Bulan wajib dipilih.',
            'total_employees.required' => 'Rata-rata jumlah tenaga kerja wajib diisi.',
            'total_man_hours.required' => 'Total jam kerja (Man-Hours) wajib diisi.',
        ];
    }

    protected function failedAuthorization()
    {
        abort(403, 'Hanya Admin / MR atau Departemen HR yang berhak mengelola data Input Man-Hours.');
    }
}
