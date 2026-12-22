<?php

declare(strict_types=1);

namespace App\Modules\Content\Filament\Resources\WaitlistEntries;

use App\Modules\Content\Enums\WaitlistSource;
use App\Modules\Content\Filament\Resources\WaitlistEntries\Pages\ListWaitlistEntries;
use App\Modules\Content\Models\WaitlistEntry;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * «لیست انتظار» (owner, 2026-12-12): who asked for an SMS when Hutana starts selling, newest first, with the total on
 * the menu. Read only: people join from the cart and /waitlist while checkout is closed.
 */
final class WaitlistEntryResource extends Resource
{
    protected static ?string $model = WaitlistEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'عضو لیست انتظار';

    protected static ?string $pluralModelLabel = 'لیست انتظار';

    public static function getNavigationBadge(): ?string
    {
        $count = WaitlistEntry::query()->count();

        return $count > 0 ? PersianDigits::toPersian($count) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(WaitlistEntry::COLUMN_CREATED_AT, 'desc')
            ->columns([
                IdColumn::make(searchable: true),
                TextColumn::make(WaitlistEntry::COLUMN_NAME)
                    ->label('نام')
                    ->searchable(),
                TextColumn::make(WaitlistEntry::COLUMN_MOBILE)
                    ->label('موبایل')
                    ->extraAttributes(['dir' => 'ltr'])
                    ->copyable()
                    ->searchable(),
                TextColumn::make(WaitlistEntry::COLUMN_SOURCE)
                    ->label('از کجا')
                    ->formatStateUsing(fn (WaitlistSource $state): string => $state->label()),
                TextColumn::make(WaitlistEntry::COLUMN_NOTIFIED_AT)
                    ->label('پیامک شروع فروش')
                    ->placeholder('هنوز نه')
                    ->jalaliDateTime(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                TextColumn::make(WaitlistEntry::COLUMN_CREATED_AT)
                    ->label('عضویت')
                    ->jalaliDateTime() // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make(WaitlistEntry::COLUMN_SOURCE)
                    ->label('از کجا')
                    ->options(array_column(array_map(fn (WaitlistSource $source): array => [$source->value, $source->label()], WaitlistSource::cases()), 1, 0)),
                TernaryFilter::make('notified')
                    ->label('پیامک شروع فروش')
                    ->trueLabel('فرستاده شده')
                    ->falseLabel('فرستاده نشده')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull(WaitlistEntry::COLUMN_NOTIFIED_AT),
                        false: fn (Builder $query): Builder => $query->whereNull(WaitlistEntry::COLUMN_NOTIFIED_AT),
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWaitlistEntries::route('/'),
        ];
    }
}
