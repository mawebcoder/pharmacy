<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One saved Tipax answer per parcel, not per order (owner, 2026-12-18): an order in several boxes keeps each box's
 * status. The new index comes first, so the order's foreign key always has one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parcel_trackings', function (Blueprint $table): void {
            $table->unique(['order_id', 'tracking_code']);
        });

        Schema::table('parcel_trackings', function (Blueprint $table): void {
            $table->dropUnique(['order_id']);
        });
    }

    public function down(): void
    {
        Schema::table('parcel_trackings', function (Blueprint $table): void {
            $table->unique('order_id');
        });

        Schema::table('parcel_trackings', function (Blueprint $table): void {
            $table->dropUnique(['order_id', 'tracking_code']);
        });
    }
};
