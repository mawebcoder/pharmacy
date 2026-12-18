<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The product's own attribute order (owner, 2026-12-18): attribute ids the admin put first, in that order. The product
 * page shows them first (the top five in «ویژگی‌های اصلی»), then the rest in the attributes' order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->json('attribute_order')->nullable()->after('interactions');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('attribute_order');
        });
    }
};
