<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Articles among the static pages (owner, 2026-12-15): buying and comparison guides («راهنماها») are pages of type
 * article, with a publish date, an optional reviewer line and an optional hub (a category, subcategory or tag) they
 * lead to. Existing pages stay plain pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->string('type', 16)->default('page')->after('slug');
            $table->timestamp('published_at')->nullable()->after('is_active');
            $table->string('reviewer', 120)->nullable()->after('published_at');
            $table->string('hub_type', 16)->nullable()->after('reviewer');
            $table->unsignedBigInteger('hub_id')->nullable()->after('hub_type');

            $table->index(['type', 'is_active']);
            $table->index(['hub_type', 'hub_id']);
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropIndex(['type', 'is_active']);
            $table->dropIndex(['hub_type', 'hub_id']);
            $table->dropColumn(['type', 'published_at', 'reviewer', 'hub_type', 'hub_id']);
        });
    }
};
