<?php

namespace Tests\Feature;

use App\Services\TurnstileVerifier;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileVerifierTest extends TestCase
{
    public function test_disabled_by_default_when_keys_are_empty(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
            'services.turnstile.force_enabled' => true,
        ]);

        Http::fake();

        $verifier = app(TurnstileVerifier::class);

        $this->assertFalse($verifier->isEnabled());
        $this->assertTrue($verifier->verify(null));
        Http::assertNothingSent();
    }

    public function test_disabled_in_testing_environment_unless_forced(): void
    {
        config([
            'services.turnstile.site_key' => 'site-key',
            'services.turnstile.secret_key' => 'secret-key',
            'services.turnstile.force_enabled' => false,
        ]);

        Http::fake();

        $verifier = app(TurnstileVerifier::class);

        $this->assertFalse($verifier->isEnabled());
        $this->assertTrue($verifier->verify(''));
        Http::assertNothingSent();
    }

    public function test_verifies_valid_and_invalid_tokens_when_enabled(): void
    {
        config([
            'services.turnstile.site_key' => 'site-key',
            'services.turnstile.secret_key' => 'secret-key',
            'services.turnstile.force_enabled' => true,
        ]);

        Http::fake([
            TurnstileVerifier::VERIFY_URL => Http::sequence()
                ->push(['success' => true, 'hostname' => parse_url((string) config('app.url'), PHP_URL_HOST), 'action' => 'contact'], 200)
                ->push(['success' => false], 200),
        ]);

        $verifier = app(TurnstileVerifier::class);

        $this->assertTrue($verifier->isEnabled());
        $this->assertFalse($verifier->verify(''));
        $this->assertTrue($verifier->verify('valid-token', '127.0.0.1'));
        $this->assertFalse($verifier->verify('invalid-token', '127.0.0.1'));
    }

    public function test_contact_verify_endpoint_validates_turnstile(): void
    {
        config([
            'services.turnstile.site_key' => 'site-key',
            'services.turnstile.secret_key' => 'secret-key',
            'services.turnstile.force_enabled' => true,
        ]);

        Http::fake([
            TurnstileVerifier::VERIFY_URL => Http::sequence()
                ->push(['success' => true, 'hostname' => parse_url((string) config('app.url'), PHP_URL_HOST), 'action' => 'contact'], 200)
                ->push(['success' => false], 200),
        ]);

        $this->postJson(route('public.contact.verify'), [
            'cf-turnstile-response' => 'valid-token',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->postJson(route('public.contact.verify'), [
            'cf-turnstile-response' => 'invalid-token',
        ])->assertUnprocessable();
    }
}
