<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing suggestions saved by the agent for one analysis (marketing_save_suggestions) and shown on «پیشنهادها»:
 * what to do, where, why (the findings it comes from), and where it stands. Statuses are bookkeeping only; nothing
 * here changes the site. A set saved in one call shares batch_key and batch_hash; (batch_key, position) is unique, so
 * a resend returns the saved set instead of a copy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_analysis_id')->constrained('marketing_analyses')->cascadeOnDelete();
            $table->string('batch_key', 100);
            $table->char('batch_hash', 64);
            $table->unsignedSmallInteger('position');
            $table->string('area', 24);
            $table->string('type', 40);
            $table->string('title', 200);
            $table->text('detail');
            $table->unsignedTinyInteger('priority');
            $table->string('impact', 8);
            $table->string('effort', 8);
            $table->string('target_path', 255)->nullable();
            $table->string('main_keyword', 150)->nullable();
            $table->json('finding_refs');
            $table->text('before_text')->nullable();
            $table->text('after_text')->nullable();
            $table->string('status', 16)->default('proposed');
            $table->text('status_note')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->string('created_by', 120);
            $table->timestamps();

            $table->unique(['batch_key', 'position']);
            $table->index(['status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_suggestions');
    }
};
