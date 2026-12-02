<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When staff first opened a paid order (owner, 2026-12-03): paid orders nobody has opened yet are counted on the
 * admin menu's «سفارش‌ها», like new contact messages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('seen_at')->nullable()->after('paid_at');
            $table->index(['status', 'seen_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['status', 'seen_at']);
            $table->dropColumn('seen_at');
        });
    }
};
