<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing analyses saved by the agent through the SEO MCP server (marketing_save_analysis): one row per run of a
 * marketing skill (`skill`; runs of one hutana-marketing-pipeline pass share `run_key`), shown on that skill's page
 * and on «تحلیل‌ها» in the marketing panel: the period, the areas covered, the sources read with their windows, the
 * missing sources, the sections of findings, and the datasets drawn as stats, charts and tables, as JSON. idempotency_key makes a resend
 * return the saved row; content_hash tells a resend from a reuse of the key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_analyses', function (Blueprint $table): void {
            $table->id();
            $table->string('idempotency_key', 100)->unique();
            $table->string('skill', 48);
            $table->string('run_key', 100)->nullable();
            $table->char('content_hash', 64);
            $table->string('title', 200);
            $table->text('summary');
            $table->json('scope');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->json('sources');
            $table->json('gaps');
            $table->json('sections');
            $table->json('datasets');
            $table->unsignedSmallInteger('findings_count');
            $table->foreignId('search_console_snapshot_id')->nullable()->constrained('search_console_snapshots')->nullOnDelete();
            $table->string('created_by', 120);
            $table->timestamps();

            $table->index(['skill', 'created_at']);
            $table->index('run_key');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_analyses');
    }
};
