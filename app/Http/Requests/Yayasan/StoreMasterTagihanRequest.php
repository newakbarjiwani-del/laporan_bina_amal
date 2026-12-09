<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterTagihanRequest extends FormRequest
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
            'max:5',
            Rule::exists('mst_sekolah', 'CODE01'),
        ];

        $codes = $this->accessibleSchoolCodes();

        if ($codes !== null) {
            $codeRules[] = Rule::in($codes);
        }

        return [
            'CODE01' => $codeRules,
            'tagihan' => ['required', 'string', 'max:30'],
            'kode' => ['required', 'string', 'size:5'],
            'isINSTALLMENT' => ['required', Rule::in(['0', '1'])],
            'Priority' => ['required', 'integer', 'min:0'],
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
            'tagihan.required' => 'Nama tagihan wajib diisi.',
            'kode.required' => 'Kode tagihan wajib diisi.',
            'kode.size' => 'Kode tagihan harus 5 karakter.',
            'isINSTALLMENT.required' => 'Status cicil wajib dipilih.',
            'isINSTALLMENT.in' => 'Status cicil tidak valid.',
            'Priority.required' => 'Prioritas wajib diisi.',
            'Priority.integer' => 'Prioritas harus angka.',
            'Priority.min' => 'Prioritas minimal 0.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'CODE01' => 'sekolah',
            'tagihan' => 'nama tagihan',
            'kode' => 'kode',
            'isINSTALLMENT' => 'status cicil',
            'Priority' => 'prioritas',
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
