<?php

namespace Happenv\FilamentUserProfile\Livewire\Concerns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps `$user` the person who is signed in.
 *
 * `mount()` puts the user into the component once; every later request restores it
 * from the Livewire snapshot. The snapshot is signed, but it is not tied to a session,
 * so the restored user has to be compared with the one making the request.
 *
 * A trait hook rather than `hydrate()` on the base class, so a section that defines
 * its own `hydrate()` cannot drop the check by accident.
 */
trait ActsOnAuthenticatedUser
{
    public function hydrateActsOnAuthenticatedUser(): void
    {
        if (! $this->user instanceof Model) {
            return;
        }

        $authenticatedUser = Filament::auth()->user();

        abort_unless(
            $authenticatedUser instanceof Model && $this->user->is($authenticatedUser),
            403,
        );
    }
}
