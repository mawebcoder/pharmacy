<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An applied SEO field change can be deleted from «پیشنهادها» (owner, 2026-12-30): its logged change stays, with
 * seo_proposal_id set to null, and seo_revert_change still undoes it from the log row alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_change_log', function (Blueprint $table): void {
            $table->dropForeign(['seo_proposal_id']);
            $table->unsignedBigInteger('seo_proposal_id')->nullable()->change();
            $table->foreign('seo_proposal_id')->references('id')->on('marketing_suggestions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('seo_change_log', function (Blueprint $table): void {
            $table->dropForeign(['seo_proposal_id']);
            $table->unsignedBigInteger('seo_proposal_id')->nullable(false)->change();
            $table->foreign('seo_proposal_id')->references('id')->on('marketing_suggestions')->restrictOnDelete();
        });
    }
};
