<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageSynonymProposals;
use App\Modules\Seo\Enums\SynonymProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Mcp\Support\SynonymFacts;
use App\Modules\Seo\Models\SynonymProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('search_stage_synonym_proposals')]
#[Description('Stages search synonym changes (1–30 items); nothing changes in the search. action add: a term and 1–20 synonyms that mean the same, each phrase up to 60 characters; is_one_way true makes only the term find the synonyms (default false: every phrase finds the others). If a group with the same term exists, the new synonyms are added to it (no_change when it has them all). action remove: search_synonym_id of a whole group. Refused: an empty group, phrases the search already treats as one (already_equal, e.g. «کافئین» and «کافیین», «ضد آفتاب» and «ضدآفتاب»), a group another one already holds (duplicate_value), a term with a pending proposal (pending_exists), health-claim words (ymyl_claim). All or nothing per call. Then show the user each proposal and apply only what they confirm with search_apply_synonym_proposals.')]
final class SearchStageSynonymProposals extends SeoTool
{
    public function handle(Request $request, StageSynonymProposals $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.action' => ['required', 'string', Rule::enum(SynonymProposalAction::class)],
            'items.*.term' => ['nullable', 'string'],
            'items.*.synonyms' => ['nullable', 'array'],
            'items.*.synonyms.*' => ['string'],
            'items.*.is_one_way' => ['nullable', 'boolean'],
            'items.*.search_synonym_id' => ['nullable', 'integer'],
            'items.*.rationale' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $proposals = $stage($input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['proposals' => array_map(fn (SynonymProposal $proposal): array => SynonymFacts::proposal($proposal), $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->max(StageSynonymProposals::MAX_ITEMS)->items($schema->object([
                'action' => $schema->string()->enum(array_column(SynonymProposalAction::cases(), 'value'))->required(),
                'term' => $schema->string()->description('add only: the main phrase, as shoppers write it.'),
                'synonyms' => $schema->array()->max(StageSynonymProposals::MAX_SYNONYMS)->items($schema->string())->description('add only: phrases that mean the same as the term.'),
                'is_one_way' => $schema->boolean()->description('add only: true when only the term should find the synonyms (a broad word finding specific ones), not the other way round.'),
                'search_synonym_id' => $schema->integer()->description('remove only: the group to remove, from search_list_synonym_material.'),
                'rationale' => $schema->string()->description('Why: the spelling, language or colloquial variant, and where it was seen (names, zero-result searches).')->required(),
            ]))->required(),
        ];
    }
}
