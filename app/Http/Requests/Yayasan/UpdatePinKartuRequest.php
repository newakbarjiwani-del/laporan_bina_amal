<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePinKartuRequest extends FormRequest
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
            'new_pin' => ['required', 'string', 'max:6'],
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
            'new_pin.required' => 'PIN baru wajib diisi.',
            'new_pin.max' => 'PIN maksimal 6 karakter.',
        ];
    }
}
