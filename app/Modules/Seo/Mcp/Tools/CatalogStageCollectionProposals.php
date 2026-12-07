<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageCollectionProposals;
use App\Modules\Seo\Enums\CollectionProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\CatalogFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\CollectionProposal;
use App\Modules\Seo\Support\SeoContentRules;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('catalog_stage_collection_proposals')]
#[Description('Stages collections (1–20 items); nothing changes on the site. action create: a new collection with name_fa (Persian, 3–90 characters), name_en (Latin), slug (3–80 lowercase Latin words joined by hyphens), an optional description (plain text, up to 2000 characters), is_active (whether it goes live at once; ask the user for each collection) and its products in display order. action add_products: collection_id and the products to add to its end; products already in it are refused. Rules: 1–100 products, every one for sale (product_not_sellable); name_fa and slug unique among live, deleted and pending collections; no health-claim words. All or nothing per call. Then show the user each proposal (name, slug and URL, the products by name, whether it goes live) and apply only what they confirm with catalog_apply_collection_proposals.')]
final class CatalogStageCollectionProposals extends SeoTool
{
    public function handle(Request $request, StageCollectionProposals $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.action' => ['required', 'string', Rule::enum(CollectionProposalAction::class)],
            'items.*.collection_id' => ['nullable', 'integer'],
            'items.*.name_fa' => ['nullable', 'string'],
            'items.*.name_en' => ['nullable', 'string'],
            'items.*.slug' => ['nullable', 'string'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.is_active' => ['nullable', 'boolean'],
            'items.*.product_ids' => ['required', 'array', 'min:1'],
            'items.*.product_ids.*' => ['integer'],
            'items.*.rationale' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $proposals = $stage($input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['proposals' => array_map(fn (CollectionProposal $proposal): array => CatalogFacts::proposal($proposal), $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->max(StageCollectionProposals::MAX_ITEMS)->items($schema->object([
                'action' => $schema->string()->enum(array_column(CollectionProposalAction::cases(), 'value'))->required(),
                'collection_id' => $schema->integer()->description('add_products only: the existing collection.'),
                'name_fa' => $schema->string()->description('create only: the Persian name and H1, '.SeoContentRules::NAME_MIN.'–'.SeoContentRules::NAME_MAX.' characters.'),
                'name_en' => $schema->string()->description('create only: the English name in Latin letters.'),
                'slug' => $schema->string()->description('create only: lowercase Latin words joined by hyphens, '.SeoContentRules::SLUG_MIN.'–'.SeoContentRules::SLUG_MAX.' characters.'),
                'description' => $schema->string()->description('create only: plain text shown on the collection page and used as its meta description.'),
                'is_active' => $schema->boolean()->description('create only, required: true goes live when applied; false stays hidden until an admin switches it on.'),
                'product_ids' => $schema->array()->max(StageCollectionProposals::MAX_PRODUCTS)->items($schema->integer())->description('Products in display order.')->required(),
                'rationale' => $schema->string()->description('Why: the search intent or season, and how the products were picked.')->required(),
            ]))->required(),
        ];
    }
}
