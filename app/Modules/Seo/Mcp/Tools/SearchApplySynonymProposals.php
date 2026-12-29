<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ApplySynonymProposal;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\SynonymProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('search_apply_synonym_proposals')]
#[Description('CHANGES THE LIVE SITE SEARCH. Applies pending search synonym proposals (1–30) to hutana.ir: adds the groups or synonyms, or removes the groups, then queues sending all synonyms to the Meilisearch indexes (live within seconds). Call it ONLY after you showed the user exactly these proposals and the user said yes in chat; never on your own judgement and never for ids the user did not confirm. Each id is applied on its own: refused if it is no longer pending, marked stale if the group changed since it was proposed. Answers with each group\'s id.')]
#[IsDestructive]
final class SearchApplySynonymProposals extends SeoTool
{
    public const int MAX = 30;

    public function handle(Request $request, ApplySynonymProposal $apply): ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'proposal_ids.*' => ['integer', 'distinct'],
        ]);
        $results = [];

        foreach ($input['proposal_ids'] as $id) {
            $proposal = SynonymProposal::query()->find((int) $id);

            if ($proposal === null) {
                $results[] = ['proposal_id' => $id, 'status' => 'refused', 'reason' => 'not_found'];

                continue;
            }

            try {
                $status = $apply($proposal, null);
                $results[] = [
                    'proposal_id' => $id,
                    'status' => $status->apiName(),
                    'action' => $proposal->getAction()->value,
                    'term' => $proposal->getTerm(),
                    'search_synonym_id' => $proposal->refresh()->getSearchSynonymId(),
                ];
            } catch (SeoProposalRefused $refused) {
                $results[] = ['proposal_id' => $id, 'status' => 'refused', 'reason' => $refused->reason, 'message' => $refused->getMessage()];
            }
        }

        return $this->answer(['results' => $results]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'proposal_ids' => $schema->array()->max(self::MAX)->items($schema->integer())->description('Pending synonym proposals the user confirmed in chat.')->required(),
        ];
    }
}
