<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Box purchases («خرید کارتن», owner 2026-12-22): how many of a box we bought, at what unit price (rial), from whom and
 * when. Never edited or deleted; the latest one sets the box's price at checkout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_box_purchases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('box_id');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->string('supplier', 120)->nullable();
            $table->date('purchased_on');
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['box_id', 'purchased_on', 'id']);
            $table->foreign('box_id')->references('id')->on('shipping_boxes')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_box_purchases');
    }
};
