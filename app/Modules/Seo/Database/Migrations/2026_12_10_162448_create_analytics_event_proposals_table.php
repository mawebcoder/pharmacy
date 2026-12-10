<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * GA4 events proposed by the hutana-analytics-events skill (owner, 2026-12-10) and shown on «پیشنهاد رویدادها»: the
 * event, the funnel stage, what triggers it and where in the code, its parameters, the business question it answers,
 * and where it stands. Nothing here changes the site: an approved event is built in the code on dev, then marked
 * applied once it is live. A set staged in one call shares batch_key and batch_hash; (batch_key, position) is unique,
 * so a resend returns the staged set instead of a copy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_event_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_analysis_id')->constrained('marketing_analyses')->cascadeOnDelete();
            $table->string('batch_key', 100);
            $table->char('batch_hash', 64);
            $table->unsignedSmallInteger('position');
            $table->string('event_name', 40);
            $table->string('stage', 16);
            $table->text('trigger');
            $table->string('source_file', 255)->nullable();
            $table->string('target_path', 255)->nullable();
            $table->json('parameters');
            $table->text('question');
            $table->text('evidence');
            $table->boolean('is_key_event');
            $table->unsignedTinyInteger('priority');
            $table->string('effort', 8);
            $table->string('status', 16)->default('proposed');
            $table->text('status_note')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->string('created_by', 120);
            $table->timestamps();

            $table->unique(['batch_key', 'position']);
            $table->index(['status', 'priority']);
            $table->index('event_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_event_proposals');
    }
};
