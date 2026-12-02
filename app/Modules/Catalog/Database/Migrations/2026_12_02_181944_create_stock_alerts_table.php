<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «خبرم کن» (owner, 2026-12-02): a signed-in customer waits for an out-of-stock product; one row per customer and
 * product. The SMS when it is back in stock ends the wait; a discount SMS is sent once (discount_notified_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('product_id');
            $table->timestamp('discount_notified_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['customer_id', 'product_id']);
            $table->index('product_id');
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
