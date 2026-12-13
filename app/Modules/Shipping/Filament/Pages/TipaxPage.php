<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Pages;

use App\Modules\Shipping\Filament\Widgets\TipaxMismatchesWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxParcelsWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxStatsWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxTicketsWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxTransactionsWidget;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * «تیپاکس» in «ارسال» (owner, 2026-12-13; on the dashboard before), for staff who see orders: the Tipax counts, the
 * boxes still out, support tickets and order mismatches, and for super admins the wallet and the account's transactions.
 */
final class TipaxPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'ارسال';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'تیپاکس';

    protected static ?string $title = 'تیپاکس';

    protected static ?string $slug = 'tipax';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('ViewAny:Order') ?? false;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TipaxStatsWidget::class,
            TipaxParcelsWidget::class,
            TipaxTicketsWidget::class,
            TipaxMismatchesWidget::class,
            TipaxTransactionsWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 1;
    }
}
