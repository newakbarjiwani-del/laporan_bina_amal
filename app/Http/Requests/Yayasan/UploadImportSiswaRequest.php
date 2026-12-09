<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadImportSiswaRequest extends FormRequest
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

        $user = $this->user();
        $codes = $user instanceof CyberKey ? $user->schoolAccessCodes() : [];

        if ($codes !== null) {
            $codeRules[] = Rule::in($codes);
        }

        return [
            'CODE01' => $codeRules,
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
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
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'File harus berformat .xlsx.',
        ];
    }
}
