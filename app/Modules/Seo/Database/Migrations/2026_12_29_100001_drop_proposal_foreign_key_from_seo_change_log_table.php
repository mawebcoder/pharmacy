<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The change log points at seo_proposals; its rows move into marketing_suggestions next, so the foreign key goes
 * until the log points at the new ids (owner, 2026-12-29).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_change_log', function (Blueprint $table): void {
            $table->dropForeign(['seo_proposal_id']);
        });
    }

    public function down(): void
    {
        Schema::table('seo_change_log', function (Blueprint $table): void {
            $table->foreign('seo_proposal_id')->references('id')->on('seo_proposals')->restrictOnDelete();
        });
    }
};
