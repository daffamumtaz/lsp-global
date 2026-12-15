<?php

namespace App\Filament\Pages\Auth;

use App\Services\TurnstileVerifier;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public string $turnstileToken = '';

    public function form(Schema $schema): Schema
    {
        $components = [
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getRememberFormComponent(),
        ];

        if (app(TurnstileVerifier::class)->isEnabled()) {
            $components[] = View::make('filament.components.turnstile')
                ->viewData([
                    'siteKey' => app(TurnstileVerifier::class)->siteKey(),
                ]);
        }

        return $schema->components($components);
    }

    public function authenticate(): ?LoginResponse
    {
        $verifier = app(TurnstileVerifier::class);

        if (! $verifier->verify($this->turnstileToken, request()->ip(), 'admin_login')) {
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');

            throw ValidationException::withMessages([
                'data.email' => 'Verifikasi keamanan gagal. Silakan coba lagi.',
            ]);
        }

        if ($verifier->isEnabled()) {
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');
        }

        return parent::authenticate();
    }
}
