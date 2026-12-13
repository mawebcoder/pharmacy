<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Widgets;

use App\Modules\Shipping\Queries\TipaxDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * «تیکت‌های پشتیبانی تیپاکس» on «تیپاکس» in «ارسال» (TipaxPage; owner, 2026-12-12/13), for staff who see orders: the account's
 * latest support tickets at Tipax with their department, priority and status. Tickets are opened in Tipax's panel.
 */
final class TipaxTicketsWidget extends TableWidget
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
            ->heading('تیکت‌های پشتیبانی تیپاکس')
            ->records(function (): array {
                $records = [];

                foreach (app(TipaxDashboard::class)->service()['tickets'] ?? [] as $index => $ticket) {
                    $records[$ticket['id'] ?: $index + 1] = $ticket;
                }

                return $records;
            })
            ->columns([
                TextColumn::make('id')->label('شماره'),
                TextColumn::make('date')->label('تاریخ')->placeholder('—'),
                TextColumn::make('subject')->label('موضوع')->placeholder('—')->wrap(),
                TextColumn::make('department')->label('واحد')->placeholder('—'),
                TextColumn::make('priority')->label('اولویت')->placeholder('—'),
                TextColumn::make('status')->label('وضعیت')->badge()->color('gray')->placeholder('—'),
            ])
            ->emptyStateHeading(fn (): string => app(TipaxDashboard::class)->service()['tickets'] === null ? 'تیپاکس پاسخ نداد' : 'تیکتی نیست')
            ->emptyStateIcon(Heroicon::OutlinedLifebuoy);
    }
}
