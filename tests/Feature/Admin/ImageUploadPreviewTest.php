<?php

declare(strict_types=1);

use App\Modules\Media\Filament\Forms\ImageUpload;

it('previews uploaded images through signed bucket links, not the CDN that challenges the widget\'s requests', function (): void {
    config(['media-library.disk_name' => 's3']);

    expect(ImageUpload::make('logo', 'brand_logo')->getVisibility())->toBe('private');
});
