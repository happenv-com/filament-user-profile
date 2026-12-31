<?php

use Filament\Schemas\Schema;
use Happenv\FilamentUserProfile\Pages\MyProfilePage;

/**
 * The page inherits save() from Filament's EditProfile, so the schemas behind it must
 * not offer fields that the page does not show.
 */
it('does not keep the default Filament profile schemas behind the page', function (string $schema) {
    $page = new MyProfilePage;

    expect($page->{$schema}(Schema::make($page))->getComponents(withHidden: true))->toBe([]);
})->with(['form', 'content']);
