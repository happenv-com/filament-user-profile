<?php

namespace Happenv\FilamentUserProfile\Livewire;

use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Happenv\FilamentUserProfile\Rules\CurrentPassword;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

class PersonalInfo extends MyProfileComponent
{
    protected string $view = 'happenv-filament-user-profile::livewire.edit-component';

    public ?array $data = [];

    public $user;

    #[Locked]
    public $userClass;

    protected array $only = ['name', 'email'];

    protected string $avatarColumn = 'avatar_url';

    /**
     * The avatar field is only part of the form when avatars are enabled, so it
     * is only persisted then. Without this it would be filtered out of both the
     * form fill and the update, and an uploaded avatar would silently vanish.
     *
     * @return array<int, string>
     */
    protected function getOnly(): array
    {
        if (! $this->getPlugin()->hasAvatars()) {
            return $this->only;
        }

        return [...$this->only, $this->avatarColumn];
    }

    public function getTitle(): string
    {
        return __('happenv-filament-user-profile::default.profile.personal_info.heading');
    }

    public function getDescription(): string
    {
        return __('happenv-filament-user-profile::default.profile.personal_info.subheading');
    }

    public function mount(): void
    {
        $this->user = Filament::getCurrentPanel()->auth()->user();

        $this->userClass = get_class($this->user);

        /** @var Model $userModel */
        $userModel = $this->user;
        //
        $this->getForm('form')->fill($userModel->only($this->getOnly()));
    }

    public function getAvatarUploadComponent()
    {
        $fileUpload = FileUpload::make($this->avatarColumn)
            ->label(__('happenv-filament-user-profile::default.fields.avatar'))
            ->avatar()
            // avatar() accepts image/*, which includes SVG. An SVG can carry scripts, and
            // files on the public disk are served from the application's own origin.
            ->acceptedFileTypes([
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
                'image/avif',
                'image/bmp',
            ])
            ->imagePreviewHeight('200px')
            ->imageAspectRatio('1:1')
            ->disk('public')
            ->directory('avatars');

        return $fileUpload;
    }

    public function getAvatarGroupSchema(): array
    {
        return [
            $this->getAvatarUploadComponent(),
        ];
    }

    public function getPersonalDataFormSchema(): array
    {
        return [
            $this->getNameComponent(),
            $this->getEmailComponent(),
        ];
    }

    protected function getProfileFormSchema(): array
    {
        // Added here rather than in getPersonalDataFormSchema(), so a section that
        // overrides the list of personal fields still asks for the password.
        $personalDataSchema = [
            ...$this->getPersonalDataFormSchema(),
            $this->getCurrentPasswordComponent(),
        ];

        if (! $this->getPlugin()->hasAvatars()) {
            return $personalDataSchema;
        }

        $groupFields = Group::make([
            ...$this->getAvatarGroupSchema(),

            Group::make($personalDataSchema)->columnSpan(2),

        ])->columnSpanFull()->columns(3);

        return [
            $groupFields,
        ];
    }

    protected function getNameComponent(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('name')
            ->required()
            ->label(__('happenv-filament-user-profile::default.fields.name'));
    }

    protected function getEmailComponent(): Forms\Components\TextInput
    {
        /** @var Model $userModel */
        $userModel = $this->user;

        return Forms\Components\TextInput::make('email')
            ->required()
            ->email()
            ->unique($this->userClass, ignorable: $userModel)
            ->live(onBlur: true)
            ->label(__('happenv-filament-user-profile::default.fields.email'));
    }

    /**
     * Shown and required only when the e-mail is about to change. A password reset is
     * sent to that address, so changing it is as sensitive as changing the password.
     */
    protected function getCurrentPasswordComponent(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('current_password')
            ->label(__('happenv-filament-user-profile::default.password_confirm.current_password'))
            ->password()
            ->revealable()
            ->autocomplete('current-password')
            ->required()
            ->rule(new CurrentPassword(Filament::getAuthGuard()))
            ->visible(fn (Get $get): bool => $this->isEmailChanging($get('email')))
            ->dehydrated(false);
    }

    protected function isEmailChanging(mixed $email): bool
    {
        return in_array('email', $this->getOnly(), true)
            && filled($email)
            && $email !== $this->user->getAttribute('email');
    }

    public function submit(): void
    {
        parent::submit();

        unset($this->data['current_password']);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema($this->getProfileFormSchema())
            ->statePath('data');
    }
}
