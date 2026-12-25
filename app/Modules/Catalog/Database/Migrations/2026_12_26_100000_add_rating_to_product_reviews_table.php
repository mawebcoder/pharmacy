<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stars on a comment (owner, 2026-12-26): 1 to 5, required on every new comment. Comments written before have none and
 * do not count in the product's rating.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table): void {
            $table->unsignedTinyInteger('rating')->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('product_reviews', function (Blueprint $table): void {
            $table->dropColumn('rating');
        });
    }
};
