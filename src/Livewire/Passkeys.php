<?php

declare(strict_types=1);

namespace Happenv\FilamentUserProfile\Livewire;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Happenv\FilamentUserProfile\Livewire\Concerns\ConfirmsPassword;
use Happenv\FilamentUserProfile\Rules\CurrentPassword;
use Illuminate\View\View;
use Spatie\LaravelPasskeys\Livewire\PasskeysComponent;

final class Passkeys extends PasskeysComponent implements HasActions, HasSchemas
{
    use ConfirmsPassword;
    use InteractsWithActions;
    use InteractsWithSchemas;

    public string $currentPassword = '';

    public function deleteAction(): Action
    {
        return Action::make('delete')
            ->label(__('happenv-filament-user-profile::default.profile.passkeys.delete'))
            ->color('danger')
            ->requiresConfirmation()
            ->action(fn (array $arguments) => $this->deletePasskey($arguments['passkey']));
    }

    public function deletePasskey(int|string $passkeyId): void
    {
        parent::deletePasskey($passkeyId);

        Notification::make()
            ->title(__('happenv-filament-user-profile::default.profile.passkeys.deleted_notification_title'))
            ->success()
            ->send();
    }

    public function validatePasskeyProperties(): void
    {
        $this->confirmPassword();

        parent::validatePasskeyProperties();
    }

    public function storePasskey(string $passkey): void
    {
        // The browser can call this method directly, so the first step alone is not enough.
        $this->confirmPassword();

        parent::storePasskey($passkey);

        Notification::make()
            ->title(__('happenv-filament-user-profile::default.profile.passkeys.created_notification_title'))
            ->success()
            ->send();
    }

    protected function clearForm(): void
    {
        parent::clearForm();

        $this->currentPassword = '';
    }

    private function confirmPassword(): void
    {
        if (! $this->mustConfirmPassword()) {
            return;
        }

        $this->validate(
            ['currentPassword' => ['required', 'string', new CurrentPassword(Filament::getAuthGuard())]],
            attributes: ['currentPassword' => __('happenv-filament-user-profile::default.password_confirm.current_password')],
        );
    }

    public function render(): View
    {
        /** @var View $view */
        $view = view('happenv-filament-user-profile::livewire.passkeys', data: [
            'passkeys' => $this->currentUser()->passkeys()->get(),
            'mustConfirmPassword' => $this->mustConfirmPassword(),
        ]);

        return $view;
    }
}
