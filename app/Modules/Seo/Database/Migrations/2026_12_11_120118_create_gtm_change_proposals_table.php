<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Changes to the Google Tag Manager workspace proposed by the hutana-tag-manager skill (owner, 2026-12-11) and shown on
 * «تغییرات تگ منیجر»: what to create (a built-in variable, a variable, a trigger or a tag), its name, its Tag Manager
 * API body, the triggers a tag fires on (by name), why, and how to check it in Preview. Nothing reaches GTM until the
 * user confirms it in chat or an admin approves it; then ApplyGtmChanges creates it in the workspace and keeps the GTM
 * id. Publishing is a separate confirmation. A set staged in one call shares batch_key and batch_hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gtm_change_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_analysis_id')->constrained('marketing_analyses')->cascadeOnDelete();
            $table->string('batch_key', 100);
            $table->char('batch_hash', 64);
            $table->unsignedSmallInteger('position');
            $table->string('kind', 24);
            $table->string('name', 200);
            $table->json('resource');
            $table->json('firing_triggers');
            $table->text('reason');
            $table->text('preview_check');
            $table->string('status', 16)->default('proposed');
            $table->string('gtm_id', 40)->nullable();
            $table->text('status_note')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->string('created_by', 120);
            $table->timestamps();

            $table->unique(['batch_key', 'position']);
            $table->index(['status', 'kind']);
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gtm_change_proposals');
    }
};
