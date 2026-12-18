<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each packed parcel's own Tipax tracking code (owner, 2026-12-18): an order in several boxes is one Tipax registration
 * with one code per box, so every box can be followed on its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_parcels', function (Blueprint $table): void {
            $table->string('tracking_code', 64)->nullable()->after('sequence');
        });
    }

    public function down(): void
    {
        Schema::table('order_parcels', function (Blueprint $table): void {
            $table->dropColumn('tracking_code');
        });
    }
};
