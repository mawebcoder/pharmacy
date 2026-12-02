<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The «جدید» flag of a product (owner, 2026-12-02): when an admin turned it on, or null while it is off. A nightly job
 * turns it off two weeks later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->timestamp('new_since')->nullable()->after('status');
            $table->index('new_since');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['new_since']);
            $table->dropColumn('new_since');
        });
    }
};
