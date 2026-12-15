<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadBuatTagihanExcelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && $user->isAdmfak();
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
            'periode' => ['required', 'regex:/^\d{4}(0[1-9]|1[0-2])$/'],
            'thn_aka' => ['required', 'string', 'max:18', Rule::exists('mst_thn_aka', 'thn_aka')],
            'tagihan_urut' => [
                'required',
                'integer',
                Rule::exists('mst_tagihan', 'urut')->where('CODE01', $this->input('CODE01')),
            ],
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
            'periode.required' => 'Periode wajib diisi.',
            'periode.regex' => 'Periode harus 6 digit tahunbulan, contoh 202609.',
            'thn_aka.required' => 'Tahun akademik wajib dipilih.',
            'thn_aka.exists' => 'Tahun akademik tidak ditemukan.',
            'tagihan_urut.required' => 'Nama tagihan wajib dipilih.',
            'tagihan_urut.exists' => 'Tagihan tidak ditemukan untuk sekolah ini.',
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'File harus berformat .xlsx.',
        ];
    }
}
