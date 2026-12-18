<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Pricing\Actions\KeepPriceImportFile;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Filament\Imports\PriceImporter;
use App\Modules\Pricing\Filament\Pages\PriceImports;
use App\Modules\Pricing\Models\VariantPrice;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

/*
| Price import from a CSV (owner, 2026-12-18): Filament's import action on «ورود قیمت», one SKU per row with its box
| and selling price in toman; the format is checked on the columns, the SKU and pricing rules while the row is saved,
| and a failed row never stops the others. Every uploaded file is kept on the price imports disk.
*/

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create();
});

function priceImport(AdminUser $admin): Import
{
    return (new Import)->forceFill(['user_type' => $admin->getMorphClass(), 'user_id' => $admin->getKey()]);
}

function importedSku(string $sku = 'EV-D3-30'): ProductVariant
{
    return ProductVariant::factory()->for(Product::factory()->active())->create([ProductVariant::COLUMN_SKU => $sku, ProductVariant::COLUMN_OFFICIAL_PRICE => null]);
}

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function priceRow(array $overrides = []): array
{
    return ['sku' => 'EV-D3-30', 'product_name' => 'ویتامین D3', 'official_price' => '۴۸۵٬۰۰۰', 'price' => '450,000', ...$overrides];
}

it('saves a row\'s box and selling prices, typed in toman, as a new price record of the SKU', function (): void {
    $sku = importedSku();

    PriceImporter::test(import: priceImport($this->admin))->import(priceRow(['sku' => 'ev-d3-30']))->assertImported();

    $record = VariantPrice::query()->where(VariantPrice::COLUMN_VARIANT_ID, $sku->getId())->latest('id')->firstOrFail();

    expect($record->getCompareAtPrice())->toBe(4_850_000)
        ->and($record->getPrice())->toBe(4_500_000)
        ->and($record->getChangedBy())->toBe($this->admin->getKey())
        ->and($sku->refresh()->getOfficialPrice())->toBe(4_850_000)
        ->and($sku->getPrice())->toBe(4_500_000);
});

it('keeps the SKU\'s discount % on the new box price when the selling price is blank', function (): void {
    $sku = importedSku();
    $import = PriceImporter::test(import: priceImport($this->admin));

    $import->import(priceRow(['official_price' => '100000', 'price' => '90000']))->assertImported();
    $import->import(priceRow(['official_price' => '200000', 'price' => '']))->assertImported();

    $record = VariantPrice::query()->where(VariantPrice::COLUMN_VARIANT_ID, $sku->getId())->latest('id')->firstOrFail();

    expect($record->getCompareAtPrice())->toBe(2_000_000)
        ->and($record->getPrice())->toBe(1_800_000)
        ->and($record->getReason())->toBe(PriceChangeReason::Import);
});

it('refuses a row whose cells are not in the right format, before reaching the database', function (array $row, string $column): void {
    $import = PriceImporter::test(import: priceImport($this->admin))->import(priceRow($row));

    expect($import->failedRules())->toHaveKey($column)
        ->and(VariantPrice::query()->count())->toBe(0);
})->with([
    'no SKU code' => [['sku' => ''], 'sku'],
    'no box price' => [['official_price' => ''], 'official_price'],
    'a box price in words' => [['official_price' => 'صد هزار'], 'official_price'],
    'a selling price above the box' => [['price' => '500000'], 'price'],
]);

it('skips the row of an unknown SKU silently and goes on with the next one', function (): void {
    $sku = importedSku();
    $import = PriceImporter::test(import: priceImport($this->admin));

    $import->import(priceRow(['sku' => 'NOPE-1']))->assertHasNoRowFailure();
    $import->import(priceRow())->assertImported();

    expect(VariantPrice::query()->count())->toBe(1)
        ->and($sku->refresh()->getPrice())->toBe(4_500_000);
});

it('keeps an uploaded price file on the price imports disk, private, and points the import to it', function (): void {
    config(['filesystems.price_imports_disk' => 'price-test']);
    Storage::fake('price-test');
    $temporary = (string) tempnam(sys_get_temp_dir(), 'price-');
    file_put_contents($temporary, "کد SKU,قیمت روی جعبه (تومان)\nEV-D3-30,485000\n");

    $import = priceImport($this->admin)->forceFill(['file_name' => 'prices.csv', 'file_path' => $temporary, 'importer' => PriceImporter::class, 'total_rows' => 1]);
    $import->save();
    @unlink($temporary);

    expect($import->file_path)->toStartWith(KeepPriceImportFile::DIRECTORY.'/');
    Storage::disk('price-test')->assertExists($import->file_path);
    expect(Storage::disk('price-test')->get($import->file_path))->toContain('EV-D3-30')
        ->and(Storage::disk('price-test')->getVisibility($import->file_path))->toBe('private');
});

it('falls back to the default disk when no price imports disk is set', function (): void {
    config(['filesystems.price_imports_disk' => null, 'filesystems.default' => 'local']);

    expect(KeepPriceImportFile::disk())->toBe('local');
});

it('lists only price imports with their counts on «ورود قیمت»', function (): void {
    $this->actingAs($this->admin, 'admin');
    $prices = priceImport($this->admin)->forceFill(['file_name' => 'prices.csv', 'file_path' => 'x', 'importer' => PriceImporter::class, 'total_rows' => 3, 'processed_rows' => 3, 'successful_rows' => 2]);
    $prices->save();
    $other = priceImport($this->admin)->forceFill(['file_name' => 'catalog.csv', 'file_path' => 'x', 'importer' => 'App\\Other', 'total_rows' => 1]);
    $other->save();

    livewire(PriceImports::class)
        ->assertActionVisible('import')
        ->assertCanSeeTableRecords([$prices])
        ->assertCanNotSeeTableRecords([$other]);
});

it('is closed to operators', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin');

    $this->get(PriceImports::getUrl())->assertForbidden();
});
