<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each logged SEO change points at the staged change it came from, now a row of marketing_suggestions (owner,
 * 2026-12-29). The column keeps its name, seo_proposal_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_change_log', function (Blueprint $table): void {
            $table->foreign('seo_proposal_id')->references('id')->on('marketing_suggestions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('seo_change_log', function (Blueprint $table): void {
            $table->dropForeign(['seo_proposal_id']);
        });
    }
};
