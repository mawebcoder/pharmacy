<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When an assigned customer was texted about the coupon (owner, 2026-12-02), so saving the coupon again never texts
 * them twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupon_customers', function (Blueprint $table): void {
            $table->timestamp('notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coupon_customers', function (Blueprint $table): void {
            $table->dropColumn('notified_at');
        });
    }
};
