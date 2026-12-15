<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The products an article features, in the admin's order (owner, 2026-12-15): shown as product cards under its text,
 * or where the text says [[products]].
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_product', function (Blueprint $table): void {
            $table->unsignedBigInteger('page_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('sort')->default(0);

            $table->primary(['page_id', 'product_id']);
            $table->index('product_id');
            $table->foreign('page_id')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_product');
    }
};
