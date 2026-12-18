<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * No prices are set at the brand level (owner, 2026-12-17): pricing is by a discount off the printed (box) price, set
 * per SKU × supplier, product × supplier or product, and commission is worked out from the purchase document, so the
 * brand commission is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->dropColumn('commission_percent');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->decimal('commission_percent', 5, 2)->nullable()->after('description');
        });
    }
};
