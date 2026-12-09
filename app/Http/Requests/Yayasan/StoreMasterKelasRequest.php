<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && ($user->isYayasan() || $user->isAdmfak());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $codeRules = [
            'required',
            'string',
            'max:30',
            Rule::exists('mst_sekolah', 'CODE01'),
        ];

        $codes = $this->accessibleSchoolCodes();

        if ($codes !== null) {
            $codeRules[] = Rule::in($codes);
        }

        return [
            'CODE01' => $codeRules,
            'jenjang' => ['required', 'string', 'max:30'],
            'kelas' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'CODE01.required' => 'Sekolah wajib dipilih.',
            'CODE01.exists' => 'Sekolah tidak ditemukan.',
            'CODE01.in' => 'Sekolah di luar akses unit Anda.',
            'jenjang.required' => 'Kelas wajib diisi.',
            'jenjang.max' => 'Kelas maksimal 30 karakter.',
            'kelas.required' => 'Kelompok wajib diisi.',
            'kelas.max' => 'Kelompok maksimal 50 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'CODE01' => 'sekolah',
            'jenjang' => 'kelas',
            'kelas' => 'kelompok',
        ];
    }

    /**
     * @return list<string>|null
     */
    private function accessibleSchoolCodes(): ?array
    {
        $user = $this->user();

        return $user instanceof CyberKey ? $user->schoolAccessCodes() : [];
    }
}
