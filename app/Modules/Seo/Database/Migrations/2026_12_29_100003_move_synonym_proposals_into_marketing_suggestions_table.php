<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Search synonym proposals become rows of marketing_suggestions (owner, 2026-12-29; copying the rows here is the
 * owner's exception to schema-only migrations): the action, group, term, synonyms and direction go to change, the
 * group in one line to after_text, the reason to detail; pending and rejected become proposed and dismissed. Then
 * synonym_proposals is dropped.
 */
return new class extends Migration
{
    private const array STATUSES = ['pending' => 'proposed', 'rejected' => 'dismissed', 'applied' => 'applied', 'stale' => 'stale'];

    public function up(): void
    {
        foreach (DB::table('synonym_proposals')->orderBy('id')->get() as $row) {
            $synonyms = json_decode((string) $row->synonyms, true) ?? [];

            DB::table('marketing_suggestions')->insert([
                'area' => 'search',
                'type' => 'synonym',
                'fixer' => 'hutana-search-synonyms',
                'change_kind' => 'synonym',
                'title' => Str::limit(($row->action === 'remove' ? 'حذف' : 'افزودن')." مترادف: {$row->term}", 197),
                'detail' => $row->rationale,
                'priority' => 2,
                'impact' => 'medium',
                'effort' => 'low',
                'finding_refs' => '[]',
                'after_text' => $row->term.' ↔ '.implode('، ', $synonyms).($row->is_one_way ? ' (یک‌طرفه)' : ''),
                'change' => json_encode([
                    'action' => $row->action,
                    'search_synonym_id' => $row->search_synonym_id === null ? null : (int) $row->search_synonym_id,
                    'term' => $row->term,
                    'synonyms' => $synonyms,
                    'is_one_way' => (bool) $row->is_one_way,
                ], JSON_UNESCAPED_UNICODE),
                'status' => self::STATUSES[$row->status] ?? $row->status,
                'reviewed_by' => $row->reviewed_by,
                'review_note' => $row->review_note,
                'reviewed_at' => $row->reviewed_at,
                'applied_at' => $row->applied_at,
                'created_by' => $row->proposed_by,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        Schema::drop('synonym_proposals');
    }

    public function down(): void
    {
        Schema::create('synonym_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('action', 16);
            $table->foreignId('search_synonym_id')->nullable()->constrained('search_synonyms')->nullOnDelete();
            $table->string('term', 255);
            $table->json('synonyms');
            $table->boolean('is_one_way')->default(false);
            $table->text('rationale');
            $table->string('status', 16)->default('pending');
            $table->string('proposed_by', 120);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->foreign('reviewed_by')->references('id')->on('admin_users')->nullOnDelete();
        });

        $statuses = array_flip(self::STATUSES);

        foreach (DB::table('marketing_suggestions')->where('change_kind', 'synonym')->orderBy('id')->get() as $row) {
            $change = json_decode((string) $row->change, true);
            DB::table('synonym_proposals')->insert([
                'id' => $row->id,
                'action' => $change['action'],
                'search_synonym_id' => $change['search_synonym_id'] ?? null,
                'term' => $change['term'],
                'synonyms' => json_encode($change['synonyms'] ?? [], JSON_UNESCAPED_UNICODE),
                'is_one_way' => (bool) ($change['is_one_way'] ?? false),
                'rationale' => $row->detail,
                'status' => $statuses[$row->status] ?? $row->status,
                'proposed_by' => $row->created_by,
                'reviewed_by' => $row->reviewed_by,
                'review_note' => $row->review_note,
                'reviewed_at' => $row->reviewed_at,
                'applied_at' => $row->applied_at,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        DB::table('marketing_suggestions')->where('change_kind', 'synonym')->delete();
    }
};
