<?php

namespace App\Http\Requests\Auth;

use App\Rules\TurnstileValid;
use App\Services\CloudflareTurnstile;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'username' => ['required', 'string', 'max:10'],
            'password' => ['nullable', 'string', 'max:255'],
        ];

        if (app(CloudflareTurnstile::class)->enabled()) {
            $rules['cf-turnstile-response'] = ['required', 'string', app(TurnstileValid::class)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 10 karakter.',
            'cf-turnstile-response.required' => 'Centang verifikasi Cloudflare terlebih dahulu.',
        ];
    }
}
