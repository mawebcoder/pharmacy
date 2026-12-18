<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pricing without supplier prices (owner, 2026-12-17): a flash deal is a price for a SKU over a period; which supplier
 * its units are bought from is set on each order's purchase document, so the deal no longer names one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flash_deals', function (Blueprint $table): void {
            $table->dropForeign(['provider_id']);
            $table->dropColumn('provider_id');
        });
    }

    public function down(): void
    {
        Schema::table('flash_deals', function (Blueprint $table): void {
            $table->unsignedBigInteger('provider_id')->nullable()->after('variant_id');
            $table->foreign('provider_id')->references('id')->on('providers')->nullOnDelete();
        });
    }
};
