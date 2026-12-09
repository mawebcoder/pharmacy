<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The audit log of marketing suggestion statuses: one row per change, by the agent (after the user's yes in chat) or
 * an admin in the panel. Rows are never updated or deleted (MarketingSuggestionEvent throws).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_suggestion_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_suggestion_id')->constrained('marketing_suggestions')->cascadeOnDelete();
            $table->string('from_status', 16);
            $table->string('to_status', 16);
            $table->string('actor', 120);
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->boolean('user_confirmed');
            $table->text('note');
            $table->timestamp('created_at');

            $table->index(['marketing_suggestion_id', 'created_at'], 'marketing_suggestion_events_suggestion_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_suggestion_events');
    }
};
