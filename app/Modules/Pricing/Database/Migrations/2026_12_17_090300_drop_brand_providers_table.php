<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * No prices are set at the brand level (owner, 2026-12-17): the brand × supplier commission goes with the commission
 * model, and pricing by discount has no brand levels, so the table is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('brand_providers');
    }

    public function down(): void
    {
        Schema::create('brand_providers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('brand_id');
            $table->unsignedBigInteger('provider_id');
            $table->decimal('commission_percent', 5, 2);
            $table->timestamps();

            $table->unique(['brand_id', 'provider_id']);
            $table->foreign('brand_id')->references('id')->on('brands')->cascadeOnDelete();
            $table->foreign('provider_id')->references('id')->on('providers')->cascadeOnDelete();
        });
    }
};
