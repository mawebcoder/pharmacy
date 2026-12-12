<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('ga4_create_key_events')]
#[Description('CHANGES GOOGLE ANALYTICS. Marks events (1–10, e.g. purchase, sign_up) as key events of the GA4 property, counted once per event, so reports count them as conversions. It never deletes or changes other settings. Call it ONLY after you showed the user exactly these event names and the user said yes in chat, with user_confirmed true. An event that already is a key event is answered as already. Needs the service account\'s Editor role on the property; without it Google answers 403 (google_analytics_failed): tell the user to grant it in GA4 Admin → Property access management.')]
#[IsDestructive]
final class Ga4CreateKeyEvents extends SeoTool
{
    public function handle(Request $request, GoogleAnalytics $analytics): Response|ResponseFactory
    {
        $input = $request->validate([
            'event_names' => ['required', 'array', 'min:1', 'max:10'],
            'event_names.*' => ['string', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,39}$/'],
            'user_confirmed' => ['required', 'accepted'],
        ]);
        $results = [];

        try {
            foreach ($input['event_names'] as $eventName) {
                $results[] = ['event_name' => $eventName, 'status' => $analytics->createKeyEvent($eventName) ? 'created' : 'already'];
            }
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['results' => $results, 'key_events' => $analytics->keyEvents()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'event_names' => $schema->array()->max(10)->items($schema->string())->description('GA4 event names the user confirmed in chat.')->required(),
            'user_confirmed' => $schema->boolean()->description('true only after the user said yes in chat to exactly these events.')->required(),
        ];
    }
}
