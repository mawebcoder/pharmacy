<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Seo\Actions\StageTagProposals;
use App\Modules\Seo\Enums\TagProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\CatalogFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\TagProposal;
use App\Modules\Seo\Support\SeoContentRules;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('catalog_stage_tag_proposals')]
#[Description('Stages tags (1–20 items); nothing changes on the site. action create: a new tag with name_fa (Persian, 3–90 characters), name_en (Latin, optional), slug (3–80 lowercase Latin words joined by hyphens), type (nutrient: an ingredient like vitamin C or niacinamide; need: a skin or hair concern like dry skin or hair loss; general: anything else), is_featured (shown as a chip on the home page; ask the user for each tag) and optional product_ids to tag at once. action attach_products: tag_id and the products to tag; products that already carry the tag are refused. Rules: up to 100 products, every one for sale (product_not_sellable); name_fa and slug unique among live, deleted and pending tags; no health-claim words. All or nothing per call. Then show the user each proposal (name, slug and URL, type, featured or not, the products by name) and apply only what they confirm with catalog_apply_tag_proposals.')]
final class CatalogStageTagProposals extends SeoTool
{
    public function handle(Request $request, StageTagProposals $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.action' => ['required', 'string', Rule::enum(TagProposalAction::class)],
            'items.*.tag_id' => ['nullable', 'integer'],
            'items.*.name_fa' => ['nullable', 'string'],
            'items.*.name_en' => ['nullable', 'string'],
            'items.*.slug' => ['nullable', 'string'],
            'items.*.type' => ['nullable', 'string', Rule::enum(TagType::class)],
            'items.*.is_featured' => ['nullable', 'boolean'],
            'items.*.product_ids' => ['nullable', 'array'],
            'items.*.product_ids.*' => ['integer'],
            'items.*.rationale' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $proposals = $stage($input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['proposals' => array_map(fn (TagProposal $proposal): array => CatalogFacts::tagProposal($proposal), $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->max(StageTagProposals::MAX_ITEMS)->items($schema->object([
                'action' => $schema->string()->enum(array_column(TagProposalAction::cases(), 'value'))->required(),
                'tag_id' => $schema->integer()->description('attach_products only: the existing tag.'),
                'name_fa' => $schema->string()->description('create only: the Persian name shown on the chip and as the tag page H1, '.SeoContentRules::NAME_MIN.'–'.SeoContentRules::NAME_MAX.' characters.'),
                'name_en' => $schema->string()->description('create only: the English name in Latin letters.'),
                'slug' => $schema->string()->description('create only: lowercase Latin words joined by hyphens, '.SeoContentRules::SLUG_MIN.'–'.SeoContentRules::SLUG_MAX.' characters.'),
                'type' => $schema->string()->enum(array_column(TagType::cases(), 'value'))->description('create only, required: nutrient, need or general.'),
                'is_featured' => $schema->boolean()->description('create only, required: true shows the tag as a chip on the home page.'),
                'product_ids' => $schema->array()->max(StageTagProposals::MAX_PRODUCTS)->items($schema->integer())->description('Products to tag; optional for create, required for attach_products.'),
                'rationale' => $schema->string()->description('Why: the search intent, and how the products were picked.')->required(),
            ]))->required(),
        ];
    }
}
