<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-way synonym groups (hutana-search-synonyms, 2026-12-07): searching the term also finds its synonyms, but
 * searching a synonym does not find the term.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_synonyms', function (Blueprint $table): void {
            $table->boolean('is_one_way')->default(false)->after('synonyms');
        });
    }

    public function down(): void
    {
        Schema::table('search_synonyms', function (Blueprint $table): void {
            $table->dropColumn('is_one_way');
        });
    }
};
