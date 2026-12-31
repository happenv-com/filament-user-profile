<?php

namespace Happenv\FilamentUserProfile\Livewire\Concerns;

use Filament\Auth\Notifications\NoticeOfEmailChangeRequest;
use Filament\Auth\Notifications\VerifyEmail;
use Filament\Auth\Notifications\VerifyEmailChange;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Saves the user the way Filament's own profile page does: a new e-mail is either
 * held back until it is confirmed, or saved as unverified.
 */
trait UpdatesUser
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function updateUser(Model $user, array $data): void
    {
        if (array_key_exists('email', $data) && Filament::hasEmailChangeVerification()) {
            if ($user->getAttribute('email') !== $data['email']) {
                $this->sendEmailChangeVerification($user, $data['email']);

                $this->data['email'] = $user->getAttribute('email');
            }

            unset($data['email']);
        }

        $user->fill($data);

        $mustVerifyEmail = $user instanceof MustVerifyEmail && $user->isDirty('email');

        if ($mustVerifyEmail) {
            $user->setAttribute('email_verified_at', null);
        }

        $user->save();

        if ($mustVerifyEmail && Filament::hasEmailVerification()) {
            $this->sendEmailVerification($user);
        }
    }

    protected function sendEmailVerification(Model $user): void
    {
        /** @var Authenticatable&Model&MustVerifyEmail $user */
        $notification = app(VerifyEmail::class);
        $notification->url = Filament::getVerifyEmailUrl($user);

        NotificationFacade::send($user, $notification);
    }

    /**
     * Sends the confirmation link to the new address and a notice, with a link that
     * blocks the change, to the current one.
     */
    protected function sendEmailChangeVerification(Model $user, string $newEmail): void
    {
        /** @var Authenticatable&Model $user */
        $notification = app(VerifyEmailChange::class);
        $notification->url = Filament::getVerifyEmailChangeUrl($user, $newEmail);

        parse_str((string) parse_url($notification->url, PHP_URL_QUERY), $query);

        // Filament accepts the link only while the signature is cached; blocking the change
        // removes it. Newer versions prefix the key, but every version reads the bare one.
        cache()->put(
            $query['signature'],
            true,
            Carbon::createFromTimestamp((int) $query['expires']),
        );

        NotificationFacade::send($user, app(NoticeOfEmailChangeRequest::class, [
            'blockVerificationUrl' => Filament::getBlockEmailChangeVerificationUrl($user, $newEmail, $query['signature']),
            'newEmail' => $newEmail,
        ]));

        NotificationFacade::route('mail', $newEmail)->notify($notification);

        Notification::make()
            ->success()
            ->title(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.title', ['email' => e($newEmail)]))
            ->body(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.body', ['email' => e($newEmail)]))
            ->send();
    }
}
