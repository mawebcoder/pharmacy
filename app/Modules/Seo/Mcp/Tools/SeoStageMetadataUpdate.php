<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageSeoProposals;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Support\SeoContentRules;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('seo_stage_metadata_update')]
#[Description('Stages changes to existing records (1–20 items); nothing changes on the site. Fields: product seo_title, seo_description, short_description, description; category, subcategory, brand seo_title, seo_description, description; page seo_title, seo_description, body; media image_alt. Rich text (description, body) is cleaned like the admin editor cleans it; its links must be site paths to pages that open and are indexable (link_invalid). Rules: seo_title 10–51 characters without «هوتانا» (the site appends « | هوتانا»); seo_description 70–155; image_alt 5–125; no health-claim words in any field; numbers in descriptions must already be in the record (unverified_fact); no text copied from another record (duplicate_content); titles and meta unique per type. An empty value clears the field. All or nothing per call. Then show the user each before and after, and apply only what they confirm with seo_apply_proposals.')]
final class SeoStageMetadataUpdate extends SeoTool
{
    public function handle(Request $request, StageSeoProposals $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.entity_type' => ['required', 'string'],
            'items.*.entity_id' => ['required', 'integer'],
            'items.*.updates' => ['required', 'array', 'min:1'],
            'items.*.updates.*' => ['nullable', 'string'],
            'items.*.rationale' => ['required', 'string', 'max:1000'],
            'items.*.requires_medical_review' => ['sometimes', 'boolean'],
        ]);

        try {
            $proposals = $stage($input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['proposals' => array_map(fn (SeoProposal $proposal): array => [
            'proposal_id' => $proposal->getId(),
            'entity_type' => $proposal->getEntityType()->value,
            'entity_id' => $proposal->getEntityId(),
            'url' => $proposal->getUrl(),
            'field' => $proposal->getField(),
            'before' => $proposal->getBefore(),
            'after' => $proposal->getAfter(),
            'flags' => $proposal->getFlags(),
            'status' => $proposal->getStatus()->value,
        ], $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->max(StageSeoProposals::MAX_ITEMS)->items($schema->object([
                'entity_type' => $schema->string()->enum(['product', 'category', 'subcategory', 'brand', 'page', 'media'])->required(),
                'entity_id' => $schema->integer()->required(),
                'updates' => $schema->object([
                    'seo_title' => $schema->string()->description('10–'.SeoContentRules::TITLE_MAX.' characters.'),
                    'seo_description' => $schema->string()->description(SeoContentRules::DESCRIPTION_MIN.'–'.SeoContentRules::DESCRIPTION_MAX.' characters.'),
                    'short_description' => $schema->string()->description('Product only; plain text.'),
                    'description' => $schema->string()->description('Product, category, subcategory, brand; HTML with p, h2, h3, strong, em, ul, ol, li, blockquote, a.'),
                    'body' => $schema->string()->description('Static page body, HTML.'),
                    'image_alt' => $schema->string()->description('Media only: Persian alt text, 5–125 characters.'),
                ])->required(),
                'rationale' => $schema->string()->description('Why: the problem and the main search phrase.')->required(),
                'requires_medical_review' => $schema->boolean()->description('Health content; set automatically for supplements, medicines and medical devices.'),
            ]))->required(),
        ];
    }
}
