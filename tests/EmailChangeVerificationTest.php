<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Happenv\FilamentUserProfile\Livewire\MyProfileComponent;
use Happenv\FilamentUserProfile\UserProfilePlugin;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;

class VerifiableUser extends User implements MustVerifyEmail
{
    protected $table = 'verifiable_users';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['email_verified_at' => 'datetime'];
}

class EmailSection extends MyProfileComponent
{
    /** @var array<int, string> */
    public array $requestedEmails = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(Model $user, array $data): void
    {
        $this->updateUser($user, $data);
    }

    protected function sendEmailChangeVerification(Model $user, string $newEmail): void
    {
        $this->requestedEmails[] = $newEmail;
    }
}

function emailPanel(bool $changeVerification): void
{
    $panel = Panel::make()
        ->default()
        ->id('email-verification')
        ->path('email-verification')
        ->plugin(UserProfilePlugin::make());

    if ($changeVerification) {
        $panel->emailChangeVerification();
    }

    Filament::registerPanel(fn (): Panel => $panel);
    Filament::setCurrentPanel($panel);
}

beforeEach(function () {
    Schema::create('verifiable_users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email');
        $table->timestamp('email_verified_at')->nullable();
    });

    $this->user = VerifiableUser::create([
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'email_verified_at' => now(),
    ]);
});

it('marks a changed email as unverified', function () {
    emailPanel(changeVerification: false);

    (new EmailSection)->save($this->user, ['name' => 'Jane', 'email' => 'new@example.com']);

    expect($this->user->fresh())
        ->email->toBe('new@example.com')
        ->hasVerifiedEmail()->toBeFalse();
});

it('keeps the email verified when it does not change', function () {
    emailPanel(changeVerification: false);

    (new EmailSection)->save($this->user, ['name' => 'Janet', 'email' => 'jane@example.com']);

    expect($this->user->fresh())
        ->name->toBe('Janet')
        ->hasVerifiedEmail()->toBeTrue();
});

it('holds the new email back until it is confirmed when the panel verifies email changes', function () {
    emailPanel(changeVerification: true);

    $section = new EmailSection;
    $section->save($this->user, ['name' => 'Janet', 'email' => 'new@example.com']);

    expect($section->requestedEmails)->toBe(['new@example.com'])
        ->and($this->user->fresh())
        ->name->toBe('Janet')
        ->email->toBe('jane@example.com')
        ->hasVerifiedEmail()->toBeTrue();
});
