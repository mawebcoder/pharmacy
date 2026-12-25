<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The product's rating from its approved comments' stars (owner, 2026-12-26), kept up to date when a comment is approved
 * or rejected, so product cards show it without counting comments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('rating_average', 3, 2)->nullable()->after('sales_30d');
            $table->unsignedInteger('rating_count')->default(0)->after('rating_average');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['rating_average', 'rating_count']);
        });
    }
};
