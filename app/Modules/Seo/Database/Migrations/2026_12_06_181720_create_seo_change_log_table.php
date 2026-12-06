<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every SEO field change made live from an approved proposal (hutana-seo-mcp): before, after, who proposed it, and how it
 * was approved: by an admin in «پیشنهادهای سئو» or by the user confirming in chat. Append-only: rows are never
 * updated or deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_change_log', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seo_proposal_id')->constrained('seo_proposals')->restrictOnDelete();
            $table->string('entity_type', 32);
            $table->unsignedBigInteger('entity_id');
            $table->string('field', 32);
            $table->string('url', 2048);
            $table->text('before')->nullable();
            $table->text('after')->nullable();
            $table->string('proposed_by', 120);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->string('approved_via', 32);
            $table->timestamp('created_at')->nullable();

            $table->index(['entity_type', 'entity_id']);
            $table->foreign('approved_by')->references('id')->on('admin_users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_change_log');
    }
};
