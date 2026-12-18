<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commission from the purchase document (owner, 2026-12-17): the commission setting it copied is dropped (its box and
 * list prices are already kept). Its commission is recorded from the purchase document instead
 * (PurchaseProgress): the cost of its counted units, the profit on them and the commission % (profit ÷ cost), stored
 * so dashboards can filter and add them up over any period.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['commission_percent', 'commission_source']);
        });

        // A second statement: the new commission column takes the dropped one's name.
        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('purchase_cost')->nullable()->after('paid_total');
            $table->bigInteger('revenue')->nullable()->after('purchase_cost');
            $table->decimal('commission_percent', 8, 2)->nullable()->after('revenue');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['purchase_cost', 'revenue', 'commission_percent']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('commission_percent', 5, 2)->nullable()->after('unit_cost');
            $table->string('commission_source', 24)->nullable()->after('commission_percent');
        });
    }
};
