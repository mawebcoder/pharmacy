<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Collections proposed by the SEO MCP agent (hutana-seo-mcp, user decision 2026-12-07): a new collection with its
 * products, or products to add to an existing one. Nothing reaches the site until the user confirms it in chat or an
 * admin approves the row in «پیشنهادهای کالکشن» (ApplyCollectionProposal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('action', 16);
            $table->foreignId('collection_id')->nullable()->constrained('collections')->nullOnDelete();
            $table->string('name_fa')->nullable();
            $table->string('name_en')->nullable();
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->nullable();
            $table->json('product_ids');
            $table->text('rationale');
            $table->string('status', 16)->default('pending');
            $table->string('proposed_by', 120);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->foreign('reviewed_by')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_proposals');
    }
};
