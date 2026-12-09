<?php

namespace App\Http\Requests\Kantin;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;

class StoreTapBelanjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && $user->isKantin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tap_id' => ['required', 'string', 'max:16'],
            'pin' => ['required', 'string', 'max:6'],
            'belanja' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tap_id.required' => 'TAP ID wajib diisi.',
            'pin.required' => 'PIN wajib diisi.',
            'belanja.required' => 'Nominal belanja wajib diisi.',
            'belanja.min' => 'Nominal belanja harus lebih dari 0.',
        ];
    }
}
