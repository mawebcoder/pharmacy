<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staged changes live in marketing_suggestions with the ideas (owner, 2026-12-29): change_kind says what a row
 * changes when applied (seo_field, synonym, tag, category_move; null for an idea), change holds what is particular to
 * it, flags the review flags, and the review columns who applied or rejected it and when. A staged change does not
 * always come from a marketing run, so the run and its batch become optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_suggestions', function (Blueprint $table): void {
            $table->string('change_kind', 24)->nullable()->after('fixer');
            $table->json('change')->nullable()->after('after_text');
            $table->json('flags')->nullable()->after('change');
            $table->foreignId('reviewed_by')->nullable()->after('status_changed_at')->constrained('admin_users')->nullOnDelete();
            $table->text('review_note')->nullable()->after('reviewed_by');
            $table->timestamp('reviewed_at')->nullable()->after('review_note');
            $table->timestamp('applied_at')->nullable()->after('reviewed_at');

            $table->foreignId('marketing_analysis_id')->nullable()->change();
            $table->string('batch_key', 100)->nullable()->change();
            $table->char('batch_hash', 64)->nullable()->change();
            $table->unsignedSmallInteger('position')->nullable()->change();

            $table->index(['change_kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('marketing_suggestions', function (Blueprint $table): void {
            $table->dropIndex(['change_kind', 'status']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['change_kind', 'change', 'flags', 'review_note', 'reviewed_at', 'applied_at']);

            $table->foreignId('marketing_analysis_id')->nullable(false)->change();
            $table->string('batch_key', 100)->nullable(false)->change();
            $table->char('batch_hash', 64)->nullable(false)->change();
            $table->unsignedSmallInteger('position')->nullable(false)->change();
        });
    }
};
