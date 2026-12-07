<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ApplyCollectionProposal;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\CollectionProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('catalog_apply_collection_proposals')]
#[Description('CHANGES THE LIVE SITE. Applies pending collection proposals (1–20) to hutana.ir: creates the new collections with their products, or adds the products to existing ones. Call it ONLY after you showed the user exactly these proposals and the user said yes in chat; never on your own judgement and never for ids the user did not confirm. Each id is applied on its own: refused if it is no longer pending, marked stale if the name or slug was taken or the collection deleted since it was proposed. Products no longer for sale are left out. Answers with each collection\'s id and URL.')]
#[IsDestructive]
final class CatalogApplyCollectionProposals extends SeoTool
{
    public const int MAX = 20;

    public function handle(Request $request, ApplyCollectionProposal $apply): ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'proposal_ids.*' => ['integer', 'distinct'],
        ]);
        $results = [];

        foreach ($input['proposal_ids'] as $id) {
            $proposal = CollectionProposal::query()->find((int) $id);

            if ($proposal === null) {
                $results[] = ['proposal_id' => $id, 'status' => 'refused', 'reason' => 'not_found'];

                continue;
            }

            try {
                $status = $apply($proposal, null);
                $collection = $proposal->refresh()->getCollection();
                $results[] = [
                    'proposal_id' => $id,
                    'status' => $status->value,
                    'collection_id' => $collection?->getId(),
                    'url' => $collection === null ? null : route('collections.show', $collection->getSlug()),
                    'members_count' => $collection?->products()->count(),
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
            'proposal_ids' => $schema->array()->max(self::MAX)->items($schema->integer())->description('Pending collection proposals the user confirmed in chat.')->required(),
        ];
    }
}
