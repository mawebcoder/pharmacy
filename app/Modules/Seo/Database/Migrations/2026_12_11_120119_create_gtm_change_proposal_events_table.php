<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The audit log of Google Tag Manager change proposals: one row per change, by the agent (after the user's yes in chat)
 * or an admin in the panel. Rows are never updated or deleted (GtmChangeProposalChange throws).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gtm_change_proposal_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gtm_change_proposal_id')->constrained('gtm_change_proposals', indexName: 'gtm_change_proposal_events_proposal_foreign')->cascadeOnDelete();
            $table->string('from_status', 16);
            $table->string('to_status', 16);
            $table->string('actor', 120);
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->boolean('user_confirmed');
            $table->text('note');
            $table->timestamp('created_at');

            $table->index(['gtm_change_proposal_id', 'created_at'], 'gtm_change_proposal_events_proposal_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gtm_change_proposal_events');
    }
};
