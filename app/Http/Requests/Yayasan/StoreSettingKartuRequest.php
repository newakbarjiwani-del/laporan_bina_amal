<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;

class StoreSettingKartuRequest extends FormRequest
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
            'no_induk' => ['required', 'string', 'max:30'],
            'no_kartu' => ['required', 'string', 'max:16'],
            'pin' => ['required', 'string', 'max:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'no_induk.required' => 'No induk siswa wajib diisi.',
            'no_kartu.required' => 'No kartu wajib diisi.',
            'pin.required' => 'PIN wajib diisi.',
            'pin.max' => 'PIN maksimal 6 karakter.',
        ];
    }
}
