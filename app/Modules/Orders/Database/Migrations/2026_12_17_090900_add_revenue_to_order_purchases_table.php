<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The order's profit and commission % from its purchase document (owner, 2026-12-17): the sum of its rows' profit and
 * that as a % of their cost, kept with the registration date so dashboards can filter by period.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_purchases', function (Blueprint $table): void {
            $table->bigInteger('revenue')->default(0)->after('total_cost');
            $table->decimal('commission_percent', 8, 2)->nullable()->after('revenue');
            $table->index(['status', 'registered_at']);
        });
    }

    public function down(): void
    {
        Schema::table('order_purchases', function (Blueprint $table): void {
            $table->dropIndex(['status', 'registered_at']);
            $table->dropColumn(['revenue', 'commission_percent']);
        });
    }
};
