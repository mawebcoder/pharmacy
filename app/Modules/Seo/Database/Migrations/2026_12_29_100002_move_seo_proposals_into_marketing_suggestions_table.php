<?php

declare(strict_types=1);

use App\Modules\Seo\Enums\SeoEntityType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SEO field proposals become rows of marketing_suggestions (owner, 2026-12-29; copying the rows here is the owner's
 * exception to schema-only migrations): the value before and after go to before_text and after_text, the record and
 * field to change, the reason to detail, and pending and rejected become proposed and dismissed. The change log is
 * pointed at the new ids, then seo_proposals is dropped.
 */
return new class extends Migration
{
    private const array STATUSES = ['pending' => 'proposed', 'rejected' => 'dismissed', 'applied' => 'applied', 'stale' => 'stale'];

    public function up(): void
    {
        $newIds = [];

        foreach (DB::table('seo_proposals')->orderBy('id')->get() as $row) {
            $label = SeoEntityType::tryFrom($row->entity_type)?->label() ?? $row->entity_type;

            $newIds[$row->id] = DB::table('marketing_suggestions')->insertGetId([
                'area' => 'search',
                'type' => 'seo_field',
                'fixer' => 'hutana-seo-optimize',
                'change_kind' => 'seo_field',
                'title' => Str::limit("{$row->field} — {$label} #{$row->entity_id}", 197),
                'detail' => $row->rationale,
                'priority' => 2,
                'impact' => 'medium',
                'effort' => 'low',
                'target_path' => Str::limit(rawurldecode((string) parse_url($row->url, PHP_URL_PATH)), 250, '') ?: null,
                'finding_refs' => '[]',
                'before_text' => $row->before,
                'after_text' => $row->after,
                'change' => json_encode(['entity_type' => $row->entity_type, 'entity_id' => (int) $row->entity_id, 'url' => $row->url, 'field' => $row->field], JSON_UNESCAPED_UNICODE),
                'flags' => $row->flags,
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

        foreach (DB::table('seo_change_log')->orderBy('id')->get(['id', 'seo_proposal_id']) as $log) {
            DB::table('seo_change_log')->where('id', $log->id)->update(['seo_proposal_id' => $newIds[$log->seo_proposal_id]]);
        }

        Schema::drop('seo_proposals');
    }

    public function down(): void
    {
        Schema::create('seo_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 32);
            $table->unsignedBigInteger('entity_id');
            $table->string('url', 2048);
            $table->string('field', 32);
            $table->text('before')->nullable();
            $table->text('after')->nullable();
            $table->text('rationale');
            $table->json('flags');
            $table->string('status', 16)->default('pending');
            $table->string('proposed_by', 120);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id', 'field', 'status']);
            $table->index(['status', 'created_at']);
            $table->foreign('reviewed_by')->references('id')->on('admin_users')->nullOnDelete();
        });

        $statuses = array_flip(self::STATUSES);

        foreach (DB::table('marketing_suggestions')->where('change_kind', 'seo_field')->orderBy('id')->get() as $row) {
            $change = json_decode((string) $row->change, true);
            DB::table('seo_proposals')->insert([
                'id' => $row->id,
                'entity_type' => $change['entity_type'],
                'entity_id' => $change['entity_id'],
                'url' => $change['url'],
                'field' => $change['field'],
                'before' => $row->before_text,
                'after' => $row->after_text,
                'rationale' => $row->detail,
                'flags' => $row->flags ?? '[]',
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

        DB::table('marketing_suggestions')->where('change_kind', 'seo_field')->delete();
    }
};
