<?php

namespace Happenv\FilamentUserProfile\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Happenv\FilamentUserProfile\Livewire\BrowserSessions;
use Happenv\FilamentUserProfile\Livewire\UpdatePassword;
use Happenv\FilamentUserProfile\Rules\CurrentPassword;
use Happenv\FilamentUserProfile\UserProfilePlugin;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

class LimitedUser extends User
{
    protected $table = 'limited_users';

    protected $guarded = [];

    public $timestamps = false;
}

class LimitedUpdatePassword extends UpdatePassword
{
    public function render()
    {
        return '<div></div>';
    }
}

function currentPasswordPasses(string $password): bool
{
    return Validator::make(['password' => $password], ['password' => new CurrentPassword])->passes();
}

function useUpAttempts(): void
{
    foreach (range(1, CurrentPassword::MAX_ATTEMPTS) as $attempt) {
        expect(currentPasswordPasses('wrong-password'))->toBeFalse();
    }
}

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    config()->set('cache.default', 'array');

    Schema::create('limited_users', function (Blueprint $table) {
        $table->id();
        $table->string('password');
    });

    $panel = Panel::make()
        ->default()
        ->id('password-attempts')
        ->path('password-attempts')
        ->plugin(UserProfilePlugin::make());

    Filament::registerPanel(fn (): Panel => $panel);
    Filament::setCurrentPanel($panel);

    Livewire::component('limited_update_password', LimitedUpdatePassword::class);

    $this->user = LimitedUser::create(['password' => Hash::make('correct-password')]);

    $this->actingAs($this->user);
});

it('refuses even the right password after too many attempts, until the limit passes', function () {
    useUpAttempts();

    expect(currentPasswordPasses('correct-password'))->toBeFalse();

    $this->travel(CurrentPassword::DECAY_SECONDS + 1)->seconds();

    expect(currentPasswordPasses('correct-password'))->toBeTrue();
});

it('counts anew after the right password', function () {
    foreach (range(1, 3) as $round) {
        foreach (range(1, CurrentPassword::MAX_ATTEMPTS - 1) as $attempt) {
            expect(currentPasswordPasses('wrong-password'))->toBeFalse();
        }

        expect(currentPasswordPasses('correct-password'))->toBeTrue();
    }
});

it('counts every user separately', function () {
    useUpAttempts();

    $this->actingAs(LimitedUser::create(['password' => Hash::make('correct-password')]));

    expect(currentPasswordPasses('correct-password'))->toBeTrue();
});

it('limits the attempts when the password is changed', function () {
    $section = Livewire::test(LimitedUpdatePassword::class)
        ->set('data.new_password', 'another-password')
        ->set('data.new_password_confirmation', 'another-password')
        ->set('data.current_password', 'wrong-password');

    foreach (range(1, CurrentPassword::MAX_ATTEMPTS) as $attempt) {
        $section->call('submit')->assertHasErrors(['data.current_password']);
    }

    $section
        ->set('data.current_password', 'correct-password')
        ->call('submit')
        ->assertHasErrors(['data.current_password']);

    expect(Hash::check('correct-password', $this->user->fresh()->password))->toBeTrue();
});

it('limits the attempts when other sessions are logged out', function () {
    Event::fake([OtherDeviceLogout::class]);
    request()->setLaravelSession(session()->driver());

    foreach (range(1, CurrentPassword::MAX_ATTEMPTS) as $attempt) {
        BrowserSessions::logoutOtherBrowserSessions('wrong-password');
    }

    BrowserSessions::logoutOtherBrowserSessions('correct-password');

    Event::assertNotDispatched(OtherDeviceLogout::class);

    $this->travel(CurrentPassword::DECAY_SECONDS + 1)->seconds();

    BrowserSessions::logoutOtherBrowserSessions('correct-password');

    Event::assertDispatched(OtherDeviceLogout::class);
});
