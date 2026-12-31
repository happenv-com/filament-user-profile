<?php

namespace Happenv\FilamentUserProfile\Tests;

use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Panel;
use Filament\Schemas\Schema as FormSchema;
use Happenv\FilamentUserProfile\Livewire\Concerns\ConfirmsPassword;
use Happenv\FilamentUserProfile\Livewire\MyProfileComponent;
use Happenv\FilamentUserProfile\Livewire\Passkeys;
use Happenv\FilamentUserProfile\Livewire\SanctumTokens;
use Happenv\FilamentUserProfile\Rules\CurrentPassword;
use Happenv\FilamentUserProfile\UserProfilePlugin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\LaravelPasskeys\Livewire\PasskeysComponent;

class CredentialUser extends User
{
    protected $table = 'credential_users';

    protected $guarded = [];

    public $timestamps = false;
}

class CredentialSection extends MyProfileComponent
{
    use ConfirmsPassword;

    public bool $confirmed = false;

    public function form(FormSchema $form): FormSchema
    {
        return $form
            ->schema([$this->getCurrentPasswordComponent()])
            ->statePath('data');
    }

    public function submit(): void
    {
        $this->getForm('form')->getState();

        $this->confirmed = true;
    }

    public function render()
    {
        return '<div></div>';
    }
}

/**
 * @return array<int, string>
 */
function passkeyErrors(string $method, string $password): array
{
    $section = new Passkeys;
    $section->setId('passkeys');
    $section->currentPassword = $password;

    try {
        $section->{$method}(...($method === 'storePasskey' ? ['{}'] : []));
    } catch (ValidationException $exception) {
        return array_keys($exception->errors());
    }

    return [];
}

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    config()->set('cache.default', 'array');

    Schema::create('credential_users', function (Blueprint $table) {
        $table->id();
        $table->string('password')->nullable();
    });

    $panel = Panel::make()
        ->default()
        ->id('credential-password')
        ->path('credential-password')
        ->plugin(UserProfilePlugin::make());

    Filament::registerPanel(fn (): Panel => $panel);
    Filament::setCurrentPanel($panel);

    Livewire::component('credential_section', CredentialSection::class);

    $this->actingAs(CredentialUser::create(['password' => Hash::make('correct-password')]));
});

it('does not confirm without the current password', function (?string $password) {
    Livewire::test(CredentialSection::class)
        ->set('data.current_password', $password)
        ->call('submit')
        ->assertHasErrors(['data.current_password'])
        ->assertSet('confirmed', false);
})->with(['missing' => null, 'wrong' => 'wrong-password']);

it('confirms with the current password', function () {
    Livewire::test(CredentialSection::class)
        ->set('data.current_password', 'correct-password')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('confirmed', true);
});

it('limits the attempts to enter the current password', function () {
    $section = Livewire::test(CredentialSection::class)
        ->set('data.current_password', 'wrong-password');

    foreach (range(1, CurrentPassword::MAX_ATTEMPTS) as $attempt) {
        $section->call('submit')->assertHasErrors(['data.current_password']);
    }

    $section
        ->set('data.current_password', 'correct-password')
        ->call('submit')
        ->assertHasErrors(['data.current_password'])
        ->assertSet('confirmed', false);
});

it('does not ask a user who has no password', function () {
    $this->actingAs(CredentialUser::create(['password' => null]));

    Livewire::test(CredentialSection::class)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('confirmed', true);
});

it('asks for the password when an API token is created', function () {
    $schema = (new ReflectionMethod(SanctumTokens::class, 'getCreateTokenFormSchema'))->invoke(new SanctumTokens);

    expect(array_map(fn (Field $field): string => $field->getName(), $schema))->toContain('current_password');
});

it('asks for the password in both steps of adding a passkey', function (string $method) {
    expect(passkeyErrors($method, ''))->toBe(['currentPassword'])
        ->and(passkeyErrors($method, 'wrong-password'))->toBe(['currentPassword']);
})
    ->with(['validatePasskeyProperties', 'storePasskey'])
    ->skip(! class_exists(PasskeysComponent::class), 'spatie/laravel-passkeys is not installed.');

it('goes on to the passkey itself with the right password', function () {
    expect(passkeyErrors('storePasskey', 'correct-password'))->toBe(['name']);
})->skip(! class_exists(PasskeysComponent::class), 'spatie/laravel-passkeys is not installed.');

it('limits the attempts to add a passkey', function () {
    foreach (range(1, CurrentPassword::MAX_ATTEMPTS) as $attempt) {
        expect(passkeyErrors('storePasskey', 'wrong-password'))->toBe(['currentPassword']);
    }

    expect(passkeyErrors('storePasskey', 'correct-password'))->toBe(['currentPassword']);
})->skip(! class_exists(PasskeysComponent::class), 'spatie/laravel-passkeys is not installed.');
