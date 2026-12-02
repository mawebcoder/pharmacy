<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers a coupon is assigned to (owner, 2026-12-02). Assignment only decides who sees the coupon on checkout;
 * anyone with the code can still use it. A coupon can be assigned to many customers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_customers', function (Blueprint $table): void {
            $table->unsignedBigInteger('coupon_id');
            $table->unsignedBigInteger('customer_id');

            $table->primary(['coupon_id', 'customer_id']);
            $table->index('customer_id');
            $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_customers');
    }
};
