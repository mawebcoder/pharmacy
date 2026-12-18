<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Filament\Pages;

use App\Modules\Identity\Queries\AdminNames;
use App\Modules\Pricing\Actions\KeepPriceImportFile;
use App\Modules\Pricing\Filament\Imports\PriceImporter;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * «ورود قیمت» (owner, 2026-12-18): SKU prices from a CSV with Filament's import action (PriceImporter: SKU code,
 * product name, box price and selling price, applied in the background in chunks of 50), and the log of every price
 * file uploaded: who, when, row counts, the file itself (kept on the price imports disk, KeepPriceImportFile) and the
 * failed rows with their reasons.
 */
final class PriceImports extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'قیمت‌گذاری';

    protected static ?string $navigationParentItem = AdminNavigation::PRICING_SUPPLY;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'ورود قیمت';

    protected static ?string $title = 'ورود قیمت';

    protected static ?string $slug = 'price-imports';

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $count = fn (int|string|null $state): string => PersianDigits::toPersian((int) $state);

        return $table
            ->query(fn (): Builder => Import::query()->where('importer', PriceImporter::class))
            ->defaultSort('id', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('file_name')->label('فایل')->searchable(),
                TextColumn::make('user_id')
                    ->label('بارگذاری توسط')
                    ->formatStateUsing(fn (int|string|null $state): string => $state === null ? '—' : (app(AdminNames::class)->for([(int) $state])[(int) $state] ?? 'مدیر حذف‌شده')),
                TextColumn::make('completed_at')
                    ->label('وضعیت')
                    ->badge()
                    ->state(fn (Import $record): string => $record->completed_at === null ? 'در حال اعمال' : 'اعمال شد')
                    ->color(fn (Import $record): string => $record->completed_at === null ? 'gray' : 'success'),
                TextColumn::make('total_rows')->label('ردیف‌ها')->formatStateUsing($count),
                TextColumn::make('successful_rows')->label('اعمال‌شده')->formatStateUsing($count)->color('success'),
                TextColumn::make('failed_rows')
                    ->label('ناموفق')
                    ->state(fn (Import $record): int => $record->getFailedRowsCount())
                    ->formatStateUsing($count)
                    ->color(fn (int $state): ?string => $state > 0 ? 'danger' : null),
                TextColumn::make('created_at')->label('زمان')->jalaliDateTime()->sortable(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
            ])
            ->recordActions([
                Action::make('file')
                    ->label('فایل')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->visible(fn (Import $record): bool => Str::startsWith($record->file_path, KeepPriceImportFile::DIRECTORY.'/'))
                    ->action(fn (Import $record): StreamedResponse => Storage::disk(KeepPriceImportFile::disk())->download($record->file_path, $record->file_name)),
                Action::make('failedRows')
                    ->label('ردیف‌های ناموفق')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->visible(fn (Import $record): bool => $record->getFailedRowsCount() > 0)
                    ->url(fn (Import $record): string => route('filament.imports.failed-rows.download', ['import' => $record], absolute: false)),
            ])
            ->emptyStateHeading('هنوز فایل قیمتی وارد نشده است.')
            ->emptyStateDescription('«ورود قیمت از فایل» را بزنید.');
    }

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('ورود قیمت از فایل')
                ->modalHeading('ورود قیمت از فایل CSV')
                ->importer(PriceImporter::class)
                ->chunkSize(PriceImporter::CHUNK_SIZE),
        ];
    }
}
