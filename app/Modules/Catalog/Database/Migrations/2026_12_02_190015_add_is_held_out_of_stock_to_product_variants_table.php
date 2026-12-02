<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «ناموجود (دستی)» (owner, 2026-12-02): an admin holds a SKU out of stock whatever its suppliers have, until released.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->boolean('is_held_out_of_stock')->default(false)->after('stock_status');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropColumn('is_held_out_of_stock');
        });
    }
};
