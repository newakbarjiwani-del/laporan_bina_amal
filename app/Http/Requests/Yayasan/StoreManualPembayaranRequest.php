<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreManualPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && ($user->isYayasan() || $user->isAdmfak() || $user->isKasir() || $user->isBprs());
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
            'CODE01' => $codeRules,
            'id_keu' => ['required', 'string', 'max:30'],
            'custid' => ['required', 'integer', 'min:1'],
            'bayar' => ['required', 'array'],
            'bayar.*' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'CODE01.required' => 'Kode sekolah wajib dipilih.',
            'CODE01.exists' => 'Sekolah tidak ditemukan.',
            'CODE01.in' => 'Sekolah di luar akses unit Anda.',
            'id_keu.required' => 'IDKEU wajib diisi.',
            'custid.required' => 'Siswa belum dipilih. Cari siswa terlebih dahulu.',
            'bayar.required' => 'Isi nominal bayar pada tagihan yang dipilih.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $payments = collect($this->input('bayar', []))
                ->map(fn ($amount): int => (int) $amount)
                ->filter(fn (int $amount): bool => $amount > 0);

            if ($payments->isEmpty()) {
                $validator->errors()->add('bayar', 'Isi minimal satu nominal bayar lebih dari 0.');
            }
        });
    }
}
