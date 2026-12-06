<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEO field changes proposed by the SEO MCP agent (hutana-seo-mcp phase 1), one row per record and field. Nothing
 * reaches the site until an admin approves the row in «پیشنهادهای سئو» (ApplySeoProposal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 32);
            $table->unsignedBigInteger('entity_id');
            $table->string('url', 2048);
            $table->string('field', 32);
            $table->text('before')->nullable();
            $table->text('after')->nullable();
            $table->text('rationale');
            $table->json('flags');
            $table->string('status', 16)->default('pending');
            $table->string('proposed_by', 120);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id', 'field', 'status']);
            $table->index(['status', 'created_at']);
            $table->foreign('reviewed_by')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_proposals');
    }
};
