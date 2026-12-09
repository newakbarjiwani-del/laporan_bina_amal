<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterTahunAkademikRequest extends FormRequest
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
            'thn_aka' => [
                'required',
                'string',
                'max:18',
                Rule::unique('mst_thn_aka', 'thn_aka'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'thn_aka.required' => 'Tahun akademik wajib diisi.',
            'thn_aka.max' => 'Tahun akademik maksimal 18 karakter.',
            'thn_aka.unique' => 'Tahun akademik sudah ada.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'thn_aka' => 'tahun akademik',
        ];
    }
}
