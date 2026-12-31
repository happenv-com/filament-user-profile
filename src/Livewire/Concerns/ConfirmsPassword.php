<?php

namespace Happenv\FilamentUserProfile\Livewire\Concerns;

use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Happenv\FilamentUserProfile\Rules\CurrentPassword;

/**
 * For sections that hand out a way to sign in. A passkey or an API token outlives the
 * session it was created in, so having the session is not enough to create one.
 */
trait ConfirmsPassword
{
    /**
     * A user without a password (passkeys or SSO only) has nothing to confirm with.
     */
    protected function mustConfirmPassword(): bool
    {
        return filled(Filament::auth()->user()?->getAuthPassword());
    }

    protected function getCurrentPasswordComponent(): TextInput
    {
        return TextInput::make('current_password')
            ->label(__('happenv-filament-user-profile::default.password_confirm.current_password'))
            ->password()
            ->revealable()
            ->autocomplete('current-password')
            ->required()
            ->rule(new CurrentPassword(Filament::getAuthGuard()))
            ->visible(fn (): bool => $this->mustConfirmPassword())
            ->dehydrated(false);
    }
}
