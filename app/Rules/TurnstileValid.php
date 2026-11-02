<?php

namespace App\Rules;

use App\Services\CloudflareTurnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TurnstileValid implements ValidationRule
{
    public function __construct(private CloudflareTurnstile $turnstile) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->turnstile->enabled()) {
            return;
        }

        $token = is_string($value) ? $value : null;

        if (! $this->turnstile->verify($token, request()->ip())) {
            $fail('Verifikasi Cloudflare gagal. Silakan coba lagi.');
        }
    }
}
