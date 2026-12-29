<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product category moves become rows of marketing_suggestions (owner, 2026-12-29; copying the rows here is the owner's
 * exception to schema-only migrations): the target subcategory, the products, their subcategories when staged and the
 * suggestion they fix go to change, the reason to detail; pending and rejected become proposed and dismissed. Then
 * product_category_moves is dropped.
 */
return new class extends Migration
{
    private const array STATUSES = ['pending' => 'proposed', 'rejected' => 'dismissed', 'applied' => 'applied', 'stale' => 'stale'];

    public function up(): void
    {
        foreach (DB::table('product_category_moves')->orderBy('id')->get() as $row) {
            $productIds = array_map(intval(...), json_decode((string) $row->product_ids, true) ?? []);
            $productList = implode('، ', array_map(fn (int $id): string => '#'.$id, $productIds));

            DB::table('marketing_suggestions')->insert([
                'area' => 'catalog',
                'type' => 'category_move',
                'fixer' => 'hutana-categories',
                'change_kind' => 'category_move',
                'title' => 'جابه‌جایی '.count($productIds).' محصول به زیردستهٔ #'.$row->to_subcategory_id,
                'detail' => $row->rationale,
                'priority' => 2,
                'impact' => 'medium',
                'effort' => 'low',
                'finding_refs' => '[]',
                'after_text' => "محصولات {$productList} → زیردستهٔ #{$row->to_subcategory_id}",
                'change' => json_encode([
                    'to_subcategory_id' => (int) $row->to_subcategory_id,
                    'product_ids' => $productIds,
                    'before_subcategory_ids' => json_decode((string) $row->before_subcategory_ids, true) ?? [],
                    'marketing_suggestion_id' => $row->marketing_suggestion_id === null ? null : (int) $row->marketing_suggestion_id,
                ]),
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

        Schema::drop('product_category_moves');
    }

    public function down(): void
    {
        Schema::create('product_category_moves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('to_subcategory_id')->constrained('subcategories')->cascadeOnDelete();
            $table->json('product_ids');
            $table->json('before_subcategory_ids');
            $table->text('rationale');
            $table->foreignId('marketing_suggestion_id')->nullable()->constrained('marketing_suggestions')->nullOnDelete();
            $table->string('status', 16)->default('pending');
            $table->string('proposed_by', 120);
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        $statuses = array_flip(self::STATUSES);

        foreach (DB::table('marketing_suggestions')->where('change_kind', 'category_move')->orderBy('id')->get() as $row) {
            $change = json_decode((string) $row->change, true);
            DB::table('product_category_moves')->insert([
                'id' => $row->id,
                'to_subcategory_id' => $change['to_subcategory_id'],
                'product_ids' => json_encode($change['product_ids'] ?? []),
                'before_subcategory_ids' => json_encode($change['before_subcategory_ids'] ?? []),
                'rationale' => $row->detail,
                'marketing_suggestion_id' => $change['marketing_suggestion_id'] ?? null,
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

        DB::table('marketing_suggestions')->where('change_kind', 'category_move')->delete();
    }
};
