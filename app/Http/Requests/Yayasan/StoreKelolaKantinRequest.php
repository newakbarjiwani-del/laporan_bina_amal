<?php

namespace App\Http\Requests\Yayasan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKelolaKantinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_kantin' => ['required', 'string', 'max:50'],
            'CODE01' => ['required', 'string', 'max:10', Rule::exists('mst_sekolah', 'CODE01')],
            'users' => ['nullable', 'string', 'max:10', 'alpha_dash:ascii', Rule::unique('cyber_key', 'users')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kantin.required' => 'Nama kantin wajib diisi.',
            'CODE01.required' => 'Unit kantin wajib dipilih.',
            'CODE01.exists' => 'Unit kantin tidak valid.',
            'users.unique' => 'Username kantin sudah dipakai.',
        ];
    }
}
