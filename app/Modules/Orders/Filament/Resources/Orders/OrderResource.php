<?php

declare(strict_types=1);

namespace App\Modules\Orders\Filament\Resources\Orders;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Filament\Resources\Orders\Pages\CreatePanelOrder;
use App\Modules\Orders\Filament\Resources\Orders\Pages\ListOrders;
use App\Modules\Orders\Filament\Resources\Orders\Pages\ViewOrder;
use App\Modules\Orders\Filament\Resources\Orders\RelationManagers\OrderReturnsRelationManager;
use App\Modules\Orders\Filament\Resources\Orders\Schemas\OrderInfolist;
use App\Modules\Orders\Filament\Resources\Orders\Schemas\PanelOrderForm;
use App\Modules\Orders\Filament\Resources\Orders\Tables\OrdersTable;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Filament\RelationManagers\OrderPaymentsRelationManager;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Orders (roadmap S24, D3.5): a list whose rows open the order's page, built only from the order's snapshots. Status
 * changes, cancelling and the refund record are header actions on that page (ViewOrder). Orders are placed by
 * customers at checkout, or by staff with «ثبت سفارش» (owner, 2026-11-19); never deleted.
 */
final class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'فروش';

    protected static ?string $navigationParentItem = AdminNavigation::SALES_ORDERS;

    protected static ?int $navigationSort = 0;

    protected static ?string $modelLabel = 'سفارش';

    protected static ?string $pluralModelLabel = 'سفارش‌ها';

    protected static ?string $recordTitleAttribute = Order::COLUMN_NUMBER;

    /**
     * Paid orders no one has opened yet (owner, 2026-12-03), on the menu.
     */
    public static function getNavigationBadge(): ?string
    {
        $unseen = Order::query()
            ->where(Order::COLUMN_STATUS, OrderStatus::Paid)
            ->whereNull(Order::COLUMN_SEEN_AT)
            ->count();

        return $unseen > 0 ? PersianDigits::toPersian($unseen) : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'سفارش‌های پرداخت‌شده‌ای که هنوز باز نشده‌اند';
    }

    /**
     * The «فروش» sidebar group's label, with a red count of paid orders not yet being prepared (owner, 2026-12-22),
     * for admins who can open orders.
     */
    public static function salesGroupLabel(): string|Htmlable
    {
        $label = 'فروش';
        // Filament reads every group's label while sorting the sidebar: one count per request.
        $paid = once(fn (): int => self::canViewAny() ? Order::query()->where(Order::COLUMN_STATUS, OrderStatus::Paid)->count() : 0);

        if ($paid === 0) {
            return $label;
        }

        return new HtmlString(Blade::render(
            '<span style="display: inline-flex; align-items: center; gap: 0.5rem">{{ $label }}<x-filament::badge color="danger" size="sm">{{ $count }}</x-filament::badge></span>',
            ['label' => $label, 'count' => PersianDigits::toPersian($paid)],
        ));
    }

    /**
     * «ثبت سفارش» (owner, 2026-11-19): orders staff place for a customer.
     */
    public static function form(Schema $schema): Schema
    {
        return PanelOrderForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [OrderPaymentsRelationManager::class, OrderReturnsRelationManager::class];
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreatePanelOrder::route('/create'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
