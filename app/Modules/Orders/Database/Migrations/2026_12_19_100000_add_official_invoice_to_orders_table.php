<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The buyer's details when the customer asks for an official invoice at checkout (owner, 2026-12-19): the company or
 * organisation, its national id, economic code and phone. Null when they did not ask; the invoice is then digital only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->json('official_invoice')->nullable()->after('customer_note');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('official_invoice');
        });
    }
};
