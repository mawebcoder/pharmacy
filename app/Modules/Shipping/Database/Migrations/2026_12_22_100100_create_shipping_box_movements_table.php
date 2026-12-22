<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The box stock log («گردش کارتن», owner 2026-12-22): every change to a box's stock, in (+) or out (−), and why: a
 * purchase, an order packed or unpacked, or a count. A box's stock is the sum of its rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_box_movements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('box_id');
            $table->integer('quantity');
            $table->string('reason', 16);
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['box_id', 'reason']);
            $table->index('order_id');
            $table->foreign('box_id')->references('id')->on('shipping_boxes')->restrictOnDelete();
            $table->foreign('purchase_id')->references('id')->on('shipping_box_purchases')->restrictOnDelete();
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_box_movements');
    }
};
