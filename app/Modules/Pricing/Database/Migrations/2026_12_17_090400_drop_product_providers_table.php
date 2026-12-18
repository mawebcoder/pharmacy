<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pricing without supplier prices (owner, 2026-12-17): the SKU's price records hold the box price, the discount and
 * the selling price; the supplier and what we paid are set only on the purchase document. Products are not assigned to suppliers (no product × supplier commission or preferred supplier).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('product_providers');
    }

    public function down(): void
    {
        Schema::create('product_providers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('provider_id');
            $table->decimal('commission_percent', 5, 2)->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->timestamps();

            $table->unique(['product_id', 'provider_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('provider_id')->references('id')->on('providers')->cascadeOnDelete();
        });
    }
};
