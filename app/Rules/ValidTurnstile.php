<?php

namespace App\Rules;

use App\Services\TurnstileVerifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidTurnstile implements ValidationRule
{
    public function __construct(
        private readonly ?string $ip = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $verifier = app(TurnstileVerifier::class);

        if (! $verifier->isRequired()) {
            return;
        }

        $token = is_string($value) ? $value : null;

        if (! $verifier->verify($token, $this->ip ?? request()->ip(), 'contact')) {
            $fail('Verifikasi keamanan gagal. Silakan coba lagi.');
        }
    }
}
