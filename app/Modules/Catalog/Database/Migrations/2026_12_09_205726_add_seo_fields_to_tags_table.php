<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tag's intro and its own page title and meta description (owner, 2026-12-10), as categories and collections have;
 * blank falls back to the name and the intro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('type');
            $table->string('seo_title', 255)->nullable()->after('description');
            $table->string('seo_description', 500)->nullable()->after('seo_title');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->dropColumn(['description', 'seo_title', 'seo_description']);
        });
    }
};
