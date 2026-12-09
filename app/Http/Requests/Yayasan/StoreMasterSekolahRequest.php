<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterSekolahRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && $user->isYayasan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'CODE01' => [
                'required',
                'string',
                'max:3',
                Rule::unique('mst_sekolah', 'CODE01'),
            ],
            'DESC01' => ['required', 'string', 'max:50'],
            'Rek' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'CODE01.required' => 'Kode unit wajib diisi.',
            'CODE01.max' => 'Kode unit maksimal 3 karakter.',
            'CODE01.unique' => 'Kode unit sudah digunakan.',
            'DESC01.required' => 'Nama sekolah wajib diisi.',
            'DESC01.max' => 'Nama sekolah maksimal 50 karakter.',
            'Rek.max' => 'Rekening maksimal 50 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'CODE01' => 'kode unit',
            'DESC01' => 'nama sekolah',
            'Rek' => 'rekening',
        ];
    }
}
