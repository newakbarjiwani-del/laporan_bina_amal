<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterAkunSekolahRequest extends FormRequest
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
        $validCodes = MstSekolah::query()
            ->pluck('CODE01')
            ->map(fn ($code): string => trim((string) $code))
            ->filter()
            ->values()
            ->all();

        return [
            'users' => [
                'required',
                'string',
                'max:10',
                Rule::unique('cyber_key', 'users'),
            ],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'school_codes' => ['required', 'array', 'min:1'],
            'school_codes.*' => ['required', 'string', Rule::in($validCodes)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'users.required' => 'Username wajib diisi.',
            'users.max' => 'Username maksimal 10 karakter.',
            'users.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'school_codes.required' => 'Pilih minimal satu sekolah.',
            'school_codes.min' => 'Pilih minimal satu sekolah.',
            'school_codes.*.in' => 'Kode sekolah tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'users' => 'username',
            'password' => 'password',
            'school_codes' => 'sekolah',
        ];
    }
}
