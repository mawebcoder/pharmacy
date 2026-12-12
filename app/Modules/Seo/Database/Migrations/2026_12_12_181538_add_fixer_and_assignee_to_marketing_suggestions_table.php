<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who carries out a marketing suggestion (owner, 2026-12-12): fixer is the skill that applies it
 * (MarketingSuggestionFixer, «manual» when an admin does it by hand) and assigned_admin_id the admin responsible.
 * Suggestions saved before this have neither.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_suggestions', function (Blueprint $table): void {
            $table->string('fixer', 40)->nullable()->after('type');
            $table->foreignId('assigned_admin_id')->nullable()->after('fixer')->constrained('admin_users')->nullOnDelete();

            $table->index('fixer');
        });
    }

    public function down(): void
    {
        Schema::table('marketing_suggestions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assigned_admin_id');
            $table->dropIndex(['fixer']);
            $table->dropColumn('fixer');
        });
    }
};
