<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Security\TurnstileService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TurnstileRule implements ValidationRule
{
    /**
     * Always run validation even when cf-turnstile-response is missing or empty.
     */
    public bool $implicit = true;

    public function __construct(
        private ?string $ip = null,
        private ?string $expectedAction = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $service = app(TurnstileService::class);
        $token = is_string($value) ? $value : null;
        $result = $service->verify($token, $this->ip, $this->expectedAction);

        if (! $result['success']) {
            $fail($result['message'] ?? 'Verifikasi CAPTCHA gagal.');
        }
    }
}
