<?php

use Happenv\FilamentUserProfile\Livewire\MyProfileComponent;
use Happenv\FilamentUserProfile\Livewire\PersonalInfo;
use Illuminate\Foundation\Auth\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

class UserClassSection extends MyProfileComponent
{
    public function mount(): void
    {
        $this->userClass = User::class;
    }

    public function render()
    {
        return '<div></div>';
    }
}

class UserClassPersonalInfo extends PersonalInfo
{
    public function mount(): void
    {
        $this->userClass = User::class;
    }

    public function render()
    {
        return '<div></div>';
    }
}

/**
 * The e-mail uniqueness rule is built from $userClass, so the browser must not choose it.
 */
it('does not let the browser change the user class', function (string $name, string $component) {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));

    Livewire::component($name, $component);

    $section = Livewire::test($component)->assertSet('userClass', User::class);

    expect(fn () => $section->set('userClass', 'other_table'))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    'a section on the base class' => ['user_class_section', UserClassSection::class],
    'personal info' => ['user_class_personal_info', UserClassPersonalInfo::class],
]);
