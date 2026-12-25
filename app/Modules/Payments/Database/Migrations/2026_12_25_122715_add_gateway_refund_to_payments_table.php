<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A payment the gateway verified but the order must not keep (owner, 2026-12-25): the order was already paid, or the
 * payment's window had passed. The system sends it back through the gateway's refund API by itself, never an admin,
 * and keeps the gateway's refund id and when it was asked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('gateway_refund_id', 64)->nullable()->after('failure_reason');
            $table->timestamp('gateway_refunded_at')->nullable()->after('gateway_refund_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['gateway_refund_id', 'gateway_refunded_at']);
        });
    }
};
