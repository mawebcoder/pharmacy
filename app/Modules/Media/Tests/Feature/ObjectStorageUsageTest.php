<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Media\Filament\Pages\ObjectStoragePage;
use App\Modules\Media\Filament\Widgets\ObjectStorageWidget;
use App\Modules\Media\Jobs\MeasureObjectStorage;
use App\Modules\Media\Queries\ObjectStorageUsage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

/*
| «فضای ذخیره‌سازی» in «محتوا» (owner, 2026-12-13): the image disk's size, object count and largest folders, measured
| hourly or on «اندازه‌گیری دوباره», for super admins; not on the dashboard.
*/

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    config(['media-library.disk_name' => 'media']);
    Storage::fake('media');
});

it('adds up the disk per top folder, largest first', function (): void {
    Storage::disk('media')->put('12/original.jpg', str_repeat('a', 300));
    Storage::disk('media')->put('12/conversions/card.webp', str_repeat('a', 100));
    Storage::disk('media')->put('7/original.jpg', str_repeat('a', 50));

    $usage = app(ObjectStorageUsage::class)->measure();

    expect($usage['bytes'])->toBe(450)
        ->and($usage['objects'])->toBe(3)
        ->and($usage['folders'])->toBe([
            ['name' => '12', 'bytes' => 400, 'objects' => 2],
            ['name' => '7', 'bytes' => 50, 'objects' => 1],
        ])
        ->and(app(ObjectStorageUsage::class)->current())->toBe($usage);
});

it('queues one measurement when there is none yet', function (): void {
    Queue::fake();

    expect(app(ObjectStorageUsage::class)->current())->toBeNull();
    app(ObjectStorageUsage::class)->current();

    Queue::assertPushed(MeasureObjectStorage::class, 1);
});

it('shows the size and the panel link in «محتوا» to super admins only', function (): void {
    config(['filesystems.object_storage_panel_url' => 'https://panel.arvancloud.ir/storage/buckets/hutana']);
    Storage::disk('media')->put('12/original.jpg', str_repeat('a', 2048));
    app(ObjectStorageUsage::class)->measure();

    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin');
    expect(ObjectStoragePage::canAccess())->toBeFalse()
        ->and(ObjectStorageWidget::canView())->toBeFalse();

    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    livewire(ObjectStoragePage::class)->assertOk()->assertSee('اندازه‌گیری دوباره');
    livewire(ObjectStorageWidget::class)
        ->assertSee('حجم فایل‌ها')
        ->assertSee('۲ KB')
        ->assertSee('https://panel.arvancloud.ir/storage/buckets/hutana');
});

it('is not on the dashboard and measures again on request', function (): void {
    Queue::fake();
    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    expect(ObjectStorageWidget::isDiscovered())->toBeFalse();
    livewire(ObjectStoragePage::class)->callAction('measure');

    Queue::assertPushed(MeasureObjectStorage::class);
});
