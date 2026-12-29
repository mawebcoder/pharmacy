<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Tag proposals become rows of marketing_suggestions (owner, 2026-12-29; copying the rows here is the owner's exception
 * to schema-only migrations): the action, tag, names, slug, type, featured flag and products go to change, the reason
 * to detail; pending and rejected become proposed and dismissed. Then tag_proposals is dropped.
 */
return new class extends Migration
{
    private const array STATUSES = ['pending' => 'proposed', 'rejected' => 'dismissed', 'applied' => 'applied', 'stale' => 'stale'];

    private const array ACTIONS = ['create' => 'برچسب جدید', 'attach_products' => 'افزودن محصول'];

    public function up(): void
    {
        foreach (DB::table('tag_proposals')->orderBy('id')->get() as $row) {
            $productIds = json_decode((string) $row->product_ids, true) ?? [];

            DB::table('marketing_suggestions')->insert([
                'area' => 'catalog',
                'type' => 'tag',
                'fixer' => 'hutana-tags',
                'change_kind' => 'tag',
                'title' => Str::limit((self::ACTIONS[$row->action] ?? $row->action).': '.($row->name_fa ?? '#'.$row->tag_id), 197),
                'detail' => $row->rationale,
                'priority' => 2,
                'impact' => 'medium',
                'effort' => 'low',
                'target_path' => $row->slug === null ? null : '/t/'.$row->slug,
                'finding_refs' => '[]',
                'after_text' => trim(($row->name_fa ?? '').' '.($row->slug === null ? '' : "({$row->slug})")).' — '.count($productIds).' محصول',
                'change' => json_encode([
                    'action' => $row->action,
                    'tag_id' => $row->tag_id === null ? null : (int) $row->tag_id,
                    'name_fa' => $row->name_fa,
                    'name_en' => $row->name_en,
                    'slug' => $row->slug,
                    'type' => $row->type,
                    'is_featured' => $row->is_featured === null ? null : (bool) $row->is_featured,
                    'product_ids' => $productIds,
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

        Schema::drop('tag_proposals');
    }

    public function down(): void
    {
        Schema::create('tag_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('action', 16);
            $table->foreignId('tag_id')->nullable()->constrained('tags')->nullOnDelete();
            $table->string('name_fa')->nullable();
            $table->string('name_en')->nullable();
            $table->string('slug')->nullable();
            $table->string('type', 16)->nullable();
            $table->boolean('is_featured')->nullable();
            $table->json('product_ids');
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

        foreach (DB::table('marketing_suggestions')->where('change_kind', 'tag')->orderBy('id')->get() as $row) {
            $change = json_decode((string) $row->change, true);
            DB::table('tag_proposals')->insert([
                'id' => $row->id,
                'action' => $change['action'],
                'tag_id' => $change['tag_id'] ?? null,
                'name_fa' => $change['name_fa'] ?? null,
                'name_en' => $change['name_en'] ?? null,
                'slug' => $change['slug'] ?? null,
                'type' => $change['type'] ?? null,
                'is_featured' => $change['is_featured'] ?? null,
                'product_ids' => json_encode($change['product_ids'] ?? []),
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

        DB::table('marketing_suggestions')->where('change_kind', 'tag')->delete();
    }
};
