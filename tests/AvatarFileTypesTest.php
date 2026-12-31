<?php

use Happenv\FilamentUserProfile\Livewire\PersonalInfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

function avatarTypeIsAccepted(string $fileName): bool
{
    $types = implode(',', (new PersonalInfo)->getAvatarUploadComponent()->getAcceptedFileTypes());

    return Validator::make(
        ['avatar' => UploadedFile::fake()->create($fileName)],
        ['avatar' => "mimetypes:{$types}"],
    )->passes();
}

it('accepts raster images as an avatar', function (string $fileName) {
    expect(avatarTypeIsAccepted($fileName))->toBeTrue();
})->with(['avatar.jpg', 'avatar.png', 'avatar.gif', 'avatar.webp']);

it('does not accept an SVG as an avatar', function () {
    expect(avatarTypeIsAccepted('avatar.svg'))->toBeFalse();
});
