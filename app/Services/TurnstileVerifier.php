<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class TurnstileVerifier
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isEnabled(): bool
    {
        return $this->isRequired() && $this->siteKey() !== null && $this->secretKey() !== null;
    }

    public function isRequired(): bool
    {
        if (app()->environment(['local', 'testing']) && ! config('services.turnstile.force_enabled', false)) {
            return false;
        }

        return config('services.turnstile.required', false)
            || $this->siteKey() !== null
            || $this->secretKey() !== null;
    }

    public function siteKey(): ?string
    {
        $key = config('services.turnstile.site_key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function secretKey(): ?string
    {
        $key = config('services.turnstile.secret_key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function verify(?string $token, ?string $ip = null, ?string $action = null): bool
    {
        if (! $this->isRequired()) {
            return true;
        }

        $token = trim($token ?? '');
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (! $this->isEnabled() || $token === '' || strlen($token) > 2048 || ! is_string($hostname)) {
            return false;
        }

        $payload = ['secret' => $this->secretKey(), 'response' => $token];
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            $payload['remoteip'] = $ip;
        }

        try {
            $response = Http::asForm()
                ->withoutRedirecting()
                ->connectTimeout(2)
                ->timeout(5)
                ->post(self::VERIFY_URL, $payload);

            return $response->successful()
                && $response->json('success') === true
                && $response->json('hostname') === $hostname
                && ($action === null || $response->json('action') === $action);
        } catch (Throwable) {
            return false;
        }
    }
}
