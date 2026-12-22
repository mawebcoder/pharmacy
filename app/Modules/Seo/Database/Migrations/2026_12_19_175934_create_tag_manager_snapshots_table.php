<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Google Tag Manager container as the marketing panel («بازاریابی») last read it: one row per «به‌روزرسانی از
 * گوگل», filled by a queued job, with the workspace's tags, triggers and variables, the live version, the version
 * history and the unpublished changes as JSON. Rows older than config('services.google_tag_manager.snapshot_retention_days')
 * are pruned daily.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tag_manager_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 16);
            $table->string('container', 32)->nullable();
            $table->json('data')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_manager_snapshots');
    }
};
