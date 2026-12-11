<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\PublishGtmWorkspace;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('gtm_publish')]
#[Description('CHANGES what every visitor of hutana.ir gets: makes a version of the Google Tag Manager workspace and publishes it. Call it ONLY after the user checked the workspace in GTM Preview and said yes in chat to publishing, with user_confirmed true; a yes to applying changes is not a yes to publishing. Answers with the published version id.')]
#[IsDestructive]
final class GtmPublish extends SeoTool
{
    public function handle(Request $request, PublishGtmWorkspace $publish): Response|ResponseFactory
    {
        $input = $request->validate([
            'version_name' => ['required', 'string', 'max:100'],
            'notes' => ['required', 'string', 'max:1000'],
            'user_confirmed' => ['required', 'boolean'],
        ]);

        try {
            $version = $publish($input['version_name'], $input['notes'], userConfirmed: (bool) $input['user_confirmed']);
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['published' => $version]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'version_name' => $schema->string()->description('E.g. "GA4 events v1".')->required(),
            'notes' => $schema->string()->description('What the version adds, in Persian.')->required(),
            'user_confirmed' => $schema->boolean()->description('true only after the user said yes in chat to publishing.')->required(),
        ];
    }
}
