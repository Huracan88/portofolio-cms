<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TurnstileVerifier
{
    private const DEFAULT_VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isEnabled(): bool
    {
        $siteKey = config('services.turnstile.site_key');
        $secretKey = config('services.turnstile.secret_key');

        if (! is_string($siteKey) || ! is_string($secretKey)) {
            return false;
        }

        $siteKey = trim($siteKey);
        $secretKey = trim($secretKey);

        if ($siteKey === '' || $secretKey === '') {
            return false;
        }

        if ($this->isProduction() && ($this->isDummyKey($siteKey) || $this->isDummyKey($secretKey))) {
            return false;
        }

        return true;
    }

    public function siteKey(): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $siteKey = config('services.turnstile.site_key');

        return is_string($siteKey) ? trim($siteKey) : null;
    }

    public function verify(string $token, ?string $ipAddress = null): bool
    {
        if (trim($token) === '') {
            return false;
        }

        $secretKey = config('services.turnstile.secret_key');

        if (! is_string($secretKey) || trim($secretKey) === '') {
            return false;
        }

        $secretKey = trim($secretKey);

        if ($this->isProduction() && $this->isDummyKey($secretKey)) {
            return false;
        }

        $configuredUrl = config('services.turnstile.verify_url');
        $verifyUrl = is_string($configuredUrl) && trim($configuredUrl) !== ''
            ? $configuredUrl
            : self::DEFAULT_VERIFY_URL;

        $payload = [
            'secret' => $secretKey,
            'response' => $token,
        ];

        if ($ipAddress !== null && $ipAddress !== '') {
            $payload['remoteip'] = $ipAddress;
        }

        try {
            $response = Http::timeout(5)->asForm()->post($verifyUrl, $payload);

            return $response->successful() && $response->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Turnstile verification request failed', [
                'exception_class' => get_class($e),
            ]);

            return false;
        }
    }

    private function isProduction(): bool
    {
        return app()->environment('production') || config('app.env') === 'production';
    }

    private function isDummyKey(string $key): bool
    {
        $knownDummyKeys = [
            '1x00000000000000000000AA',
            '2x00000000000000000000AB',
            '1x00000000000000000000BB',
            '2x00000000000000000000BB',
            '3x00000000000000000000FF',
            '1x0000000000000000000000000000000AA',
            '2x0000000000000000000000000000000AA',
            '3x0000000000000000000000000000000AA',
        ];

        return in_array($key, $knownDummyKeys, true) || preg_match('/^[123]x0{10,}/', $key) === 1;
    }
}
