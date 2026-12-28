<?php

namespace App\Rules;

use App\Services\TurnstileVerifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TurnstileToken implements ValidationRule
{
    public function __construct(
        private readonly TurnstileVerifier $verifier,
        private readonly ?string $ipAddress = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail(__('Please complete the security verification.'));

            return;
        }

        if (! $this->verifier->verify($value, $this->ipAddress)) {
            $fail(__('Security verification failed. Please try again.'));
        }
    }
}
