<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Widgets;

use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Queries\TipaxDashboard;
use App\Modules\Shipping\ShippingServiceProvider;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Carbon;

/**
 * «تراکنش‌های حساب تیپاکس» on «تیپاکس» in «ارسال» (TipaxPage), for super admins: the account's latest financial documents (what
 * each shipment cost, wallet charges) as Tipax reports them.
 */
final class TipaxTransactionsWidget extends TableWidget
{
    protected static bool $isDiscovered = false;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth('admin')->user()?->can(ShippingServiceProvider::VIEW_TIPAX_ACCOUNT) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('تراکنش‌های حساب تیپاکس')
            ->records(function (): array {
                $records = [];

                foreach (app(TipaxDashboard::class)->account()['documents'] ?? [] as $index => $document) {
                    $records[$document['id'] ?: $index + 1] = $document;
                }

                return $records;
            })
            ->columns([
                TextColumn::make('date')
                    ->label('تاریخ')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : JalaliDate::display(Carbon::parse($state), 'j F Y، H:i'))
                    ->placeholder('—'),
                TextColumn::make('description')
                    ->label('شرح')
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('debt')
                    ->label('بدهکار')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? '—' : Toman::format($state))
                    ->color('danger'),
                TextColumn::make('credit')
                    ->label('بستانکار')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? '—' : Toman::format($state))
                    ->color('success'),
            ])
            ->emptyStateHeading(fn (): string => app(TipaxDashboard::class)->account()['documents'] === null ? 'تیپاکس پاسخ نداد' : 'تراکنشی نیست')
            ->emptyStateIcon(Heroicon::OutlinedBanknotes);
    }
}
