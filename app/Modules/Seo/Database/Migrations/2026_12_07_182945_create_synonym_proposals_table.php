<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Search synonym groups proposed by the SEO MCP agent (hutana-search-synonyms, 2026-12-07): a group to add or extend,
 * or one to remove. Nothing reaches the search until the user confirms it in chat or an admin approves the row in
 * «پیشنهادهای مترادف» (ApplySynonymProposal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('synonym_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('action', 16);
            $table->foreignId('search_synonym_id')->nullable()->constrained('search_synonyms')->nullOnDelete();
            $table->string('term', 255);
            $table->json('synonyms');
            $table->boolean('is_one_way')->default(false);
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
        Schema::dropIfExists('synonym_proposals');
    }
};
