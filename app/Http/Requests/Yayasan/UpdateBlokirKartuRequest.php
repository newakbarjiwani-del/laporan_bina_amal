<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlokirKartuRequest extends FormRequest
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
        return [
            'urut' => ['required', 'integer', Rule::exists('sm_pin', 'urut')],
            'id_keu' => ['nullable', 'string', 'max:30'],
            'aksi' => ['required', Rule::in(['blokir', 'buka'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'urut.required' => 'Pilih data kartu terlebih dahulu.',
            'urut.exists' => 'Data kartu tidak ditemukan.',
            'aksi.in' => 'Aksi tidak valid.',
        ];
    }
}
