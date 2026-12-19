<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        $isCreating = is_null($userId);

        return [
            'name' => ['required', 'string', 'max:120'],
            'nik' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('users', 'nik')->ignore($userId),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(62|0)[0-9]{8,15}$/',
            ],
            'password' => [
                $isCreating ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'department_id' => [
                Rule::requiredIf(fn () => $this->input('role') === User::ROLE_PIC),
                'nullable',
                'exists:departments,id',
            ],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'receive_notifications' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $digits = preg_replace('/[^0-9]/', '', (string) $this->input('phone'));
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            }
            $this->merge(['phone' => $digits]);
        }
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'nik.unique' => 'NIK sudah terdaftar pada pengguna lain.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid (gunakan format 628xxx atau 08xxx).',
            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'department_id.required' => 'PIC Departemen wajib memilih departemen yang di-assign.',
        ];
    }
}
