<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Google Search Console data as the marketing panel («بازاریابی») last fetched it: one row per «به‌روزرسانی از گوگل»,
 * filled by a queued job, with the period, the comparison period, who asked, and everything Google answered as JSON.
 * Rows older than config('services.search_console.snapshot_retention_days') are pruned daily.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_console_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 16);
            $table->unsignedSmallInteger('days');
            $table->string('compare_to', 16);
            $table->date('period_start');
            $table->date('period_end');
            $table->date('baseline_start');
            $table->date('baseline_end');
            $table->string('property', 255)->nullable();
            $table->json('data')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['days', 'compare_to', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_console_snapshots');
    }
};
