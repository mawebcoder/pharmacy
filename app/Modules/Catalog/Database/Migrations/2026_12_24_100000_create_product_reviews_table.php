<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product comments («نظرات», owner 2026-12-24): text only, no rating. A comment waits for an admin's approval; only an
 * admin answers it (admin_reply). Staff press «دیده شد» once they have seen it (viewed_at), and the unseen ones are
 * counted on the admin menu. helpful_count keeps the «این نظر برایم مفید بود» votes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('customer_id');
            $table->text('body');
            $table->string('status', 16)->default('pending');
            $table->unsignedInteger('helpful_count')->default(0);
            $table->text('admin_reply')->nullable();
            $table->unsignedBigInteger('replied_by_admin_id')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->unsignedBigInteger('viewed_by_admin_id')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'status', 'created_at']);
            $table->index(['customer_id', 'created_at']);
            $table->index('viewed_at');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('replied_by_admin_id')->references('id')->on('admin_users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('viewed_by_admin_id')->references('id')->on('admin_users')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
