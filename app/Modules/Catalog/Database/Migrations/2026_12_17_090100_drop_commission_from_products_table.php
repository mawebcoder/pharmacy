<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * No prices are set on the product (owner, 2026-12-17): the box price, the discount and the selling price live only in
 * each SKU's price records, and commission is worked out from the purchase document, so the product commission is
 * dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('commission_percent');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('commission_percent', 5, 2)->nullable()->after('brand_id');
        });
    }
};
