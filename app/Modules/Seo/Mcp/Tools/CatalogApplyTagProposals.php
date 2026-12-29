<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ApplyTagProposal;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\TagProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('catalog_apply_tag_proposals')]
#[Description('CHANGES THE LIVE SITE. Applies pending tag proposals (1–20) to hutana.ir: creates the new tags and tags their products, or tags the products with existing tags; search is updated. Call it ONLY after you showed the user exactly these proposals and the user said yes in chat; never on your own judgement and never for ids the user did not confirm. Each id is applied on its own: refused if it is no longer pending, marked stale if the name or slug was taken or the tag deleted since it was proposed. Products no longer for sale are left out. Answers with each tag\'s id and URL.')]
#[IsDestructive]
final class CatalogApplyTagProposals extends SeoTool
{
    public const int MAX = 20;

    public function handle(Request $request, ApplyTagProposal $apply): ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'proposal_ids.*' => ['integer', 'distinct'],
        ]);
        $results = [];

        foreach ($input['proposal_ids'] as $id) {
            $proposal = TagProposal::query()->find((int) $id);

            if ($proposal === null) {
                $results[] = ['proposal_id' => $id, 'status' => 'refused', 'reason' => 'not_found'];

                continue;
            }

            try {
                $status = $apply($proposal, null);
                $tag = $proposal->refresh()->getTag();
                $results[] = [
                    'proposal_id' => $id,
                    'status' => $status->apiName(),
                    'tag_id' => $tag?->getId(),
                    'url' => $tag === null ? null : route('tags.show', $tag->getSlug()),
                    'products_count' => $tag?->products()->count(),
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
            'proposal_ids' => $schema->array()->max(self::MAX)->items($schema->integer())->description('Pending tag proposals the user confirmed in chat.')->required(),
        ];
    }
}
