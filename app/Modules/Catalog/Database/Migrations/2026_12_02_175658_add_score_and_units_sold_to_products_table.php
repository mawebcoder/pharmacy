<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How lists rank a product (owner, 2026-12-02): the score an admin types, then its units sold in paid orders over all
 * time (counted nightly).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->integer('score')->default(0)->after('sales_30d');
            $table->unsignedInteger('units_sold')->default(0)->after('score');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['score', 'units_sold']);
        });
    }
};
