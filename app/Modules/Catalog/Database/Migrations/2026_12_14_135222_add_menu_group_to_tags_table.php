<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The «خرید بر اساس نیاز» group of a need tag (owner, 2026-12-14): the menus and /needs list need tags under it; a tag
 * without one stays out of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->string('menu_group', 32)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->dropColumn('menu_group');
        });
    }
};
