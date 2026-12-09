<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingBatasanRequest extends FormRequest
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
            'max:10',
            Rule::exists('mst_sekolah', 'CODE01'),
        ];

        $user = $this->user();
        $codes = $user instanceof CyberKey ? $user->schoolAccessCodes() : [];

        if ($codes !== null) {
            $codeRules[] = Rule::in($codes);
        }

        return [
            'batas_belanja_hari' => ['required', 'integer', 'min:0'],
            'CODE01' => $codeRules,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batas_belanja_hari.required' => 'Batas transaksi wajib diisi.',
            'CODE01.required' => 'Unit wajib dipilih.',
            'CODE01.exists' => 'Unit tidak valid.',
            'CODE01.in' => 'Unit di luar akses Anda.',
        ];
    }
}
