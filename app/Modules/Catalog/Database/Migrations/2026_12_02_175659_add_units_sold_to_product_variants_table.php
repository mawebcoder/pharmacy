<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A SKU's units sold in paid orders over all time (owner, 2026-12-02), counted nightly: when the admin's chosen SKU is
 * out of stock, the card shows the product's best-selling in-stock SKU.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->unsignedInteger('units_sold')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropColumn('units_sold');
        });
    }
};
