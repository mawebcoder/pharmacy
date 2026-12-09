<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A collection's SEO lifecycle (collection SEO strategy, owner 2026-12-08): its kind (evergreen, seasonal or
 * temporary), whether search engines may index it, and where a temporary one sends visitors once it ends.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table): void {
            $table->string('kind', 20)->default('evergreen')->after('is_system');
            $table->boolean('noindex')->default(false)->after('seo_description');
            $table->string('redirect_to', 255)->nullable()->after('noindex');
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table): void {
            $table->dropColumn(['kind', 'noindex', 'redirect_to']);
        });
    }
};
