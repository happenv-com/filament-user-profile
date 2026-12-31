<?php

namespace Happenv\FilamentUserProfile\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Happenv\FilamentUserProfile\Livewire\PersonalInfo;
use Happenv\FilamentUserProfile\Rules\CurrentPassword;
use Happenv\FilamentUserProfile\UserProfilePlugin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

class PasswordedUser extends User
{
    protected $table = 'passworded_users';

    protected $guarded = [];

    public $timestamps = false;
}

class PasswordedPersonalInfo extends PersonalInfo
{
    public function render()
    {
        return '<div></div>';
    }
}

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    config()->set('cache.default', 'array');

    Schema::create('passworded_users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email');
        $table->string('password');
    });

    $panel = Panel::make()
        ->default()
        ->id('email-change-password')
        ->path('email-change-password')
        ->plugin(UserProfilePlugin::make());

    Filament::registerPanel(fn (): Panel => $panel);
    Filament::setCurrentPanel($panel);

    Livewire::component('passworded_personal_info', PasswordedPersonalInfo::class);

    $this->user = PasswordedUser::create([
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'password' => Hash::make('correct-password'),
    ]);

    $this->actingAs($this->user);
});

it('does not change the email without the current password', function (?string $password) {
    Livewire::test(PasswordedPersonalInfo::class)
        ->set('data.email', 'new@example.com')
        ->set('data.current_password', $password)
        ->call('submit')
        ->assertHasErrors(['data.current_password']);

    expect($this->user->fresh()->email)->toBe('jane@example.com');
})->with(['missing' => null, 'wrong' => 'wrong-password']);

it('changes the email with the current password and forgets the password', function () {
    $section = Livewire::test(PasswordedPersonalInfo::class)
        ->set('data.email', 'new@example.com')
        ->set('data.current_password', 'correct-password')
        ->call('submit')
        ->assertHasNoErrors();

    expect($this->user->fresh()->email)->toBe('new@example.com')
        ->and($section->get('data'))->not->toHaveKey('current_password');
});

it('does not ask for the password when the email stays the same', function () {
    Livewire::test(PasswordedPersonalInfo::class)
        ->set('data.name', 'Janet')
        ->call('submit')
        ->assertHasNoErrors();

    expect($this->user->fresh()->name)->toBe('Janet');
});

it('limits the attempts to enter the current password', function () {
    $section = Livewire::test(PasswordedPersonalInfo::class)
        ->set('data.email', 'new@example.com')
        ->set('data.current_password', 'wrong-password');

    foreach (range(1, CurrentPassword::MAX_ATTEMPTS) as $attempt) {
        $section->call('submit')->assertHasErrors(['data.current_password']);
    }

    $section
        ->set('data.current_password', 'correct-password')
        ->call('submit')
        ->assertHasErrors(['data.current_password']);

    expect($this->user->fresh()->email)->toBe('jane@example.com');
});
