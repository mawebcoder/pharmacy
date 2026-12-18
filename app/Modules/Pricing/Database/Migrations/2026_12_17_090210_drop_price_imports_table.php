<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pricing without supplier prices (owner, 2026-12-17): the SKU's price records hold the box price, the discount and
 * the selling price; the supplier and what we paid are set only on the purchase document. The supplier price Excel import goes with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('price_imports');
    }

    public function down(): void
    {
        Schema::create('price_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->string('status', 16);
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_matched')->default(0);
            $table->unsignedInteger('rows_updated')->default(0);
            $table->unsignedInteger('rows_failed')->default(0);
            $table->text('error')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->foreign('admin_id')->references('id')->on('admin_users')->nullOnDelete();
        });
    }
};
