<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Widgets;

use App\Modules\Orders\Filament\Resources\Orders\OrderResource;
use App\Modules\Shipping\Queries\TipaxDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * «مغایرت سفارش‌ها با تیپاکس» on «تیپاکس» in «ارسال» (TipaxPage; owner, 2026-12-12/13), for staff who see orders: orders Tipax has
 * that the site did not register, and registrations the site holds that Tipax does not list (last 60 days).
 */
final class TipaxMismatchesWidget extends TableWidget
{
    protected static bool $isDiscovered = false;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth('admin')->user()?->can('ViewAny:Order') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('مغایرت سفارش‌ها با تیپاکس')
            ->description('سفارش‌های '.TipaxDashboard::DAYS.' روز گذشته که فقط در یک طرف ثبت شده‌اند.')
            ->records(function (): array {
                $records = [];

                foreach (app(TipaxDashboard::class)->service()['mismatches'] ?? [] as $mismatch) {
                    $records[$mismatch['side'].':'.$mismatch['trace_code']] = $mismatch;
                }

                return $records;
            })
            ->columns([
                TextColumn::make('trace_code')
                    ->label('شماره سفارش در تیپاکس')
                    ->url(fn (array $record): ?string => $record['order_id'] === null ? null : OrderResource::getUrl('view', ['record' => $record['order_id']]), shouldOpenInNewTab: true)
                    ->copyable(),
                TextColumn::make('side')
                    ->label('مغایرت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'tipax_only' ? 'در تیپاکس هست، در سایت ثبت نشده' : 'در سایت ثبت شده، در تیپاکس پیدا نشد')
                    ->color(fn (string $state): string => $state === 'tipax_only' ? 'warning' : 'danger'),
                TextColumn::make('tipax_status')->label('وضعیت در تیپاکس')->placeholder('—'),
            ])
            ->emptyStateHeading(fn (): string => app(TipaxDashboard::class)->service()['mismatches'] === null ? 'تیپاکس پاسخ نداد' : 'مغایرتی نیست')
            ->emptyStateDescription(fn (): string => app(TipaxDashboard::class)->service()['mismatches'] === null
                ? 'فهرست سفارش‌های تیپاکس خوانده نشد؛ مقایسه پس از پاسخ تیپاکس انجام می‌شود.'
                : 'همه سفارش‌های ثبت‌شده در هر دو طرف یکسان‌اند.')
            ->emptyStateIcon(Heroicon::OutlinedArrowsRightLeft);
    }
}
