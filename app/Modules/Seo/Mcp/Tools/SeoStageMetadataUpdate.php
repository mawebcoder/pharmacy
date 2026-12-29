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
#[Description('Stages changes to existing records (1–20 items); nothing changes on the site. Fields: product seo_title, seo_description, short_description, description, name_fa, name_en, slug; category, subcategory, brand seo_title, seo_description, description, name_fa, name_en, slug; tag seo_title, seo_description, description (never its name or slug); collection seo_title, seo_description (only those: its name, slug and text stay as they are); page seo_title, seo_description, body, title (the slug of a page cannot change); media image_alt. Rich text (description, body) is cleaned like the admin editor cleans it; its links must be site paths to pages that open and are indexable (link_invalid). Rules: seo_title 10–51 characters without «هوتانا» (the site appends « | هوتانا»); seo_description 70–155; image_alt 5–125; name_fa and page title 3–90 in Persian (the page H1; Arabic ي ك become ی ک); name_en 3–90 in Latin letters; slug 3–80 lowercase Latin words and digits joined by hyphens (the old address redirects 301 to the new one, and a new category slug moves the addresses of its subcategories too); names, slugs, titles and meta unique per type and never cleared; a health-claim word does not refuse the value but flags it (claim_word, with ymyl_review, and the word in claim_warning): tell the user and apply only with their review_note; numbers in names and descriptions must already be in the record (unverified_fact); no text copied from another record (duplicate_content). A field that already has a pending proposal is staged anyway with its ids in pending_warning: show the user both and apply only the one they choose (applying one marks the others stale). An empty value clears the field. All or nothing per call. Then show the user each before and after (for a slug, the old and new URL), and apply only what they confirm with seo_apply_proposals.')]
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
            'claim_warning' => ($word = SeoContentRules::claimWordIn(strip_tags((string) $proposal->getAfter()))) !== null
                ? "{$proposal->getField()} uses the health-claim word «{$word}»; show it to the user."
                : null,
            'pending_warning' => $proposal->pendingWarning(),
            'status' => $proposal->getStatus()->apiName(),
        ], $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->max(StageSeoProposals::MAX_ITEMS)->items($schema->object([
                'entity_type' => $schema->string()->enum(['product', 'category', 'subcategory', 'brand', 'tag', 'collection', 'page', 'media'])->required(),
                'entity_id' => $schema->integer()->required(),
                'updates' => $schema->object([
                    'seo_title' => $schema->string()->description('10–'.SeoContentRules::TITLE_MAX.' characters.'),
                    'seo_description' => $schema->string()->description(SeoContentRules::DESCRIPTION_MIN.'–'.SeoContentRules::DESCRIPTION_MAX.' characters.'),
                    'short_description' => $schema->string()->description('Product only; plain text.'),
                    'description' => $schema->string()->description('Product, category, subcategory, brand, tag (its intro); HTML with p, h2, h3, strong, em, ul, ol, li, blockquote, a.'),
                    'body' => $schema->string()->description('Static page body, HTML.'),
                    'image_alt' => $schema->string()->description('Media only: Persian alt text, 5–125 characters.'),
                    'name_fa' => $schema->string()->description('Product, category, subcategory, brand: the Persian name and H1, '.SeoContentRules::NAME_MIN.'–'.SeoContentRules::NAME_MAX.' characters.'),
                    'name_en' => $schema->string()->description('Product, category, subcategory, brand: the English name in Latin letters.'),
                    'slug' => $schema->string()->description('Product, category, subcategory, brand: lowercase Latin words joined by hyphens, '.SeoContentRules::SLUG_MIN.'–'.SeoContentRules::SLUG_MAX.' characters; the old address redirects 301.'),
                    'title' => $schema->string()->description('Page only: the page name and H1, in Persian.'),
                ])->required(),
                'rationale' => $schema->string()->description('Why: the problem and the main search phrase.')->required(),
                'requires_medical_review' => $schema->boolean()->description('Health content; set automatically for supplements, medicines and medical devices.'),
            ]))->required(),
        ];
    }
}
