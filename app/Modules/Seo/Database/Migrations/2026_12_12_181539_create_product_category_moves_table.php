<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products the SEO MCP agent proposes to move to another main subcategory (owner, 2026-12-12), e.g. every sunscreen
 * into «ضد آفتاب» so one page owns the query. before_subcategory_ids keeps each product's main subcategory when it was
 * staged; if one changed since, the move turns stale. Nothing reaches the site until the user confirms it in chat or
 * an admin approves it in «جابه‌جایی محصول‌ها» (ApplyProductCategoryMove).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_category_moves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('to_subcategory_id')->constrained('subcategories')->cascadeOnDelete();
            $table->json('product_ids');
            $table->json('before_subcategory_ids');
            $table->text('rationale');
            $table->foreignId('marketing_suggestion_id')->nullable()->constrained('marketing_suggestions')->nullOnDelete();
            $table->string('status', 16)->default('pending');
            $table->string('proposed_by', 120);
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_category_moves');
    }
};
