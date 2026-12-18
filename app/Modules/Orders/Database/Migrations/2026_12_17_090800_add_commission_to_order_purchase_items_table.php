<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commission per unit (owner, 2026-12-17): each purchase row records what the customer paid per unit less the unit
 * cost, that as a % of the unit cost, the units it counts (ordered less missing) and the profit on them, worked out
 * after every change to the document (PurchaseProgress) and kept for dashboards.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_purchase_items', function (Blueprint $table): void {
            $table->bigInteger('unit_commission')->default(0)->after('unit_cost');
            $table->decimal('commission_percent', 8, 2)->nullable()->after('unit_commission');
            $table->unsignedInteger('counted_quantity')->default(0)->after('commission_percent');
            $table->bigInteger('revenue')->default(0)->after('counted_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('order_purchase_items', function (Blueprint $table): void {
            $table->dropColumn(['unit_commission', 'commission_percent', 'counted_quantity', 'revenue']);
        });
    }
};
