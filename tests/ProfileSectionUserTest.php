<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Happenv\FilamentUserProfile\Livewire\MyProfileComponent;
use Happenv\FilamentUserProfile\UserProfilePlugin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

class SectionOwner extends User
{
    protected $table = 'section_owners';

    protected $guarded = [];

    public $timestamps = false;
}

class OwnedSection extends MyProfileComponent
{
    public int $saves = 0;

    public function mount(): void
    {
        $this->user = Filament::auth()->user();
    }

    public function save(): void
    {
        $this->saves++;
    }

    public function render()
    {
        return '<div></div>';
    }
}

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));

    Schema::create('section_owners', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });

    $panel = Panel::make()
        ->default()
        ->id('section-user')
        ->path('section-user')
        ->plugin(UserProfilePlugin::make());

    Filament::registerPanel(fn (): Panel => $panel);
    Filament::setCurrentPanel($panel);

    Livewire::component('owned_section', OwnedSection::class);
});

it('serves a section to the user it was opened by', function () {
    $this->actingAs(SectionOwner::create(['name' => 'Owner']));

    Livewire::test(OwnedSection::class)
        ->call('save')
        ->assertOk()
        ->assertSet('saves', 1);
});

it('refuses a section that was opened by another user', function () {
    $this->actingAs(SectionOwner::create(['name' => 'Owner']));

    $section = Livewire::test(OwnedSection::class);

    $this->actingAs(SectionOwner::create(['name' => 'Somebody else']));

    $section->call('save')->assertForbidden();
});
