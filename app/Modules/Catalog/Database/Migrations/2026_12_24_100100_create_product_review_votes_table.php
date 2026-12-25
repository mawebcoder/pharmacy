<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «این نظر برایم مفید بود» (owner, 2026-12-24): one vote per customer and comment; pressing it again takes it back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_review_votes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('review_id');
            $table->unsignedBigInteger('customer_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['review_id', 'customer_id']);
            $table->index('customer_id');
            $table->foreign('review_id')->references('id')->on('product_reviews')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_review_votes');
    }
};
