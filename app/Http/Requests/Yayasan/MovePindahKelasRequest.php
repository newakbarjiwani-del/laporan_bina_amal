<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MovePindahKelasRequest extends FormRequest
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
        $kelasRule = Rule::exists('mst_kelas', 'id');
        $codes = $this->accessibleSchoolCodes();

        if ($codes !== null) {
            $kelasRule = $kelasRule->whereIn('CODE01', $codes);
        }

        return [
            'mode' => ['required', Rule::in(['parsial', 'jamak'])],
            'kelas_asal' => ['required', 'integer', $kelasRule],
            'kelas_tujuan' => ['required', 'integer', 'different:kelas_asal', $kelasRule],
            'nama' => ['nullable', 'string', 'max:70'],
            'custids' => ['nullable', 'array'],
            'custids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'Mode pindah wajib dipilih.',
            'mode.in' => 'Mode pindah tidak valid.',
            'kelas_asal.required' => 'Kelas asal wajib dipilih.',
            'kelas_asal.exists' => 'Kelas asal tidak ditemukan.',
            'kelas_tujuan.required' => 'Kelas tujuan wajib dipilih.',
            'kelas_tujuan.exists' => 'Kelas tujuan tidak ditemukan.',
            'kelas_tujuan.different' => 'Kelas tujuan harus berbeda dari kelas asal.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('mode') === 'parsial') {
                $custids = collect($this->input('custids', []))
                    ->filter(fn ($id): bool => filled($id))
                    ->values();

                if ($custids->isEmpty()) {
                    $validator->errors()->add('custids', 'Pilih minimal satu siswa untuk pindah parsial.');
                }
            }
        });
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
