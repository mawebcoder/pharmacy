<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Filament\Resources\GtmChangeProposals\Pages\ManageGtmChangeProposals;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\GtmApplyChanges;
use App\Modules\Seo\Mcp\Tools\GtmGetContainer;
use App\Modules\Seo\Mcp\Tools\GtmPublish;
use App\Modules\Seo\Mcp\Tools\GtmStageChanges;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\GtmChangeProposalChange;
use App\Modules\Seo\Models\MarketingAnalysis;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

/*
| Google Tag Manager through the SEO MCP server (owner, 2026-12-11): the skill stages changes; only after the user's yes
| (or an admin's approval) are they created in the workspace, triggers before tags, and publishing needs its own yes.
| Only Google tags, GA4 event tags, Custom Event triggers, Data Layer and built-in variables. Google is faked.
*/

const GTM_WORKSPACE = 'https://tagmanager.googleapis.com/tagmanager/v2/accounts/6437039625/containers/327282608/workspaces/2';

function connectTagManager(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);

    config([
        'services.search_console.credentials' => json_encode(['type' => 'service_account', 'client_email' => 'hutana-seo@hutana-test.iam.gserviceaccount.com', 'private_key' => $privateKey]),
        'services.google_tag_manager.account_id' => '6437039625',
        'services.google_tag_manager.api_container_id' => '327282608',
        'services.google_tag_manager.workspace_id' => '2',
    ]);
}

/**
 * @return array<string, mixed>
 */
function gtmChangeSet(int $analysisId, string $tagType = 'gaawe'): array
{
    return [
        'analysis_id' => $analysisId,
        'idempotency_key' => 'gtm-changes-2026-12-11',
        'items' => [
            ['kind' => 'tag', 'name' => 'GA4 - Event - ecommerce', 'resource' => ['type' => $tagType, 'parameter' => [['type' => 'template', 'key' => 'eventName', 'value' => '{{Event}}']]], 'firing_triggers' => ['CE - ecommerce events'], 'reason' => 'همهٔ رویدادهای فروشگاهی.', 'preview_check' => 'افزودن به سبد تگ را اجرا کند.'],
            ['kind' => 'trigger', 'name' => 'CE - ecommerce events', 'resource' => ['type' => 'customEvent', 'customEventFilter' => [['type' => 'matchRegex', 'parameter' => [['type' => 'template', 'key' => 'arg0', 'value' => '{{_event}}'], ['type' => 'template', 'key' => 'arg1', 'value' => '^(add_to_cart|purchase)$']]]]], 'reason' => 'رویدادهای فروشگاهی.', 'preview_check' => 'روشن شود.'],
            ['kind' => 'built_in_variable', 'name' => 'Event', 'resource' => ['type' => 'event'], 'reason' => 'نام رویداد.', 'preview_check' => 'مقدار Event دیده شود.'],
        ],
    ];
}

beforeEach(fn () => Http::preventStrayRequests());

it('answers phase_not_enabled until the container is configured', function (): void {
    Http::fake();
    config(['services.google_tag_manager.account_id' => null, 'services.google_tag_manager.api_container_id' => null]);

    HutanaSeoServer::tool(GtmGetContainer::class)->assertHasErrors(['phase_not_enabled']);
    Http::assertNothingSent();
});

it('stages a run\'s changes without calling Google, and refuses Custom HTML, unknown triggers and names already proposed', function (): void {
    Http::fake();
    $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::TagManager)->create();

    HutanaSeoServer::tool(GtmStageChanges::class, gtmChangeSet($run->getId(), 'html'))->assertHasErrors(['gtm_change_refused']);
    HutanaSeoServer::tool(GtmStageChanges::class, [...gtmChangeSet($run->getId()), 'items' => [gtmChangeSet($run->getId())['items'][0]]])->assertHasErrors(['gtm_change_refused']);
    HutanaSeoServer::tool(GtmStageChanges::class, gtmChangeSet($run->getId()))->assertOk()->assertSee(['"status":"proposed"', '"kind":"tag"', 'marketing/gtm-changes']);
    HutanaSeoServer::tool(GtmStageChanges::class, [...gtmChangeSet($run->getId()), 'idempotency_key' => 'gtm-changes-again'])->assertHasErrors(['gtm_change_refused']);

    expect(GtmChangeProposal::query()->count())->toBe(3);
    Http::assertNothingSent();
});

it('stores the whole resource body, with the tag\'s parameter and the trigger\'s customEventFilter', function (): void {
    Http::fake();
    $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::TagManager)->create();
    $items = gtmChangeSet($run->getId())['items'];

    HutanaSeoServer::tool(GtmStageChanges::class, [...gtmChangeSet($run->getId()), 'items' => [...$items, ['kind' => 'variable', 'name' => 'DLV - coupon', 'resource' => ['parameter' => [['type' => 'template', 'key' => 'name', 'value' => 'coupon']]], 'reason' => 'کد کوپن.', 'preview_check' => 'مقدار داشته باشد.']]])->assertHasErrors(['gtm_change_refused']);
    HutanaSeoServer::tool(GtmStageChanges::class, gtmChangeSet($run->getId()))->assertOk();

    $resources = GtmChangeProposal::query()->get()->mapWithKeys(fn (GtmChangeProposal $proposal): array => [$proposal->getName() => $proposal->getResource()])->all();
    expect($resources['GA4 - Event - ecommerce'])->toEqual($items[0]['resource'])
        ->and($resources['CE - ecommerce events'])->toEqual($items[1]['resource']);
});

it('applies only with the user\'s yes, triggers before tags with their GTM ids, and logs it', function (): void {
    connectTagManager();
    $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::TagManager)->create();
    HutanaSeoServer::tool(GtmStageChanges::class, gtmChangeSet($run->getId()))->assertOk();
    $ids = GtmChangeProposal::query()->pluck(GtmChangeProposal::COLUMN_ID)->all();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.gtm', 'expires_in' => 3599]),
        GTM_WORKSPACE.'/built_in_variables*' => Http::response(['builtInVariable' => [['type' => 'event']]]),
        GTM_WORKSPACE.'/triggers' => fn (Request $request) => $request->method() === 'POST' ? Http::response(['triggerId' => '7']) : Http::response(['trigger' => []]),
        GTM_WORKSPACE.'/tags' => Http::response(['tagId' => '9']),
        'tagmanager.googleapis.com/tagmanager/v2/accounts/6437039625/containers/327282608/versions:live' => Http::response([], 404),
        GTM_WORKSPACE.'/variables' => Http::response(['variable' => []]),
    ]);

    HutanaSeoServer::tool(GtmApplyChanges::class, ['proposal_ids' => $ids, 'note' => 'بله', 'user_confirmed' => false])->assertHasErrors(['confirmation_required']);
    Http::assertNothingSent();

    HutanaSeoServer::tool(GtmApplyChanges::class, ['proposal_ids' => $ids, 'note' => 'کاربر گفت بله', 'user_confirmed' => true])->assertOk()->assertSee(['"failed":null', '"gtm_id":"9"', '"gtm_id":"7"']);

    $urls = collect(Http::recorded())->map(fn (array $pair): string => $pair[0]->method().' '.$pair[0]->url())->filter(fn (string $call): bool => str_starts_with($call, 'POST https://tagmanager'))->values()->all();
    expect($urls)->toBe(['POST '.GTM_WORKSPACE.'/built_in_variables?type=event', 'POST '.GTM_WORKSPACE.'/triggers', 'POST '.GTM_WORKSPACE.'/tags']);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === GTM_WORKSPACE.'/tags' && $request['firingTriggerId'] === ['7'] && $request['name'] === 'GA4 - Event - ecommerce' && $request['parameter'] == [['type' => 'template', 'key' => 'eventName', 'value' => '{{Event}}']]);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === GTM_WORKSPACE.'/triggers' && $request['customEventFilter'][0]['type'] === 'matchRegex');
    expect(GtmChangeProposal::query()->where(GtmChangeProposal::COLUMN_STATUS, MarketingSuggestionStatus::Applied)->count())->toBe(3)
        ->and(GtmChangeProposalChange::query()->where(GtmChangeProposalChange::COLUMN_USER_CONFIRMED, true)->count())->toBe(6);
});

it('stops at the first change Google refuses and keeps the rest as they were', function (): void {
    connectTagManager();
    $trigger = GtmChangeProposal::factory()->create();
    $tag = GtmChangeProposal::factory()->tag()->create();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.gtm', 'expires_in' => 3599]),
        GTM_WORKSPACE.'/triggers' => Http::response(['error' => ['message' => 'The caller does not have permission']], 403),
    ]);

    HutanaSeoServer::tool(GtmApplyChanges::class, ['proposal_ids' => [$trigger->getId(), $tag->getId()], 'note' => 'بله', 'user_confirmed' => true])->assertOk()
        ->assertSee(['"code":"gtm_failed"', 'must be on the container with Publish']);

    expect($trigger->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Proposed)
        ->and($tag->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Proposed);
});

it('publishes only with its own yes', function (): void {
    connectTagManager();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.gtm', 'expires_in' => 3599]),
        GTM_WORKSPACE.':create_version' => Http::response(['containerVersion' => ['path' => 'accounts/6437039625/containers/327282608/versions/3', 'containerVersionId' => '3', 'name' => 'GA4 events v1']]),
        'tagmanager.googleapis.com/tagmanager/v2/accounts/6437039625/containers/327282608/versions/3:publish' => Http::response(['containerVersion' => ['containerVersionId' => '3']]),
    ]);

    HutanaSeoServer::tool(GtmPublish::class, ['version_name' => 'GA4 events v1', 'notes' => 'رویدادها', 'user_confirmed' => false])->assertHasErrors(['confirmation_required']);
    Http::assertNothingSent();

    HutanaSeoServer::tool(GtmPublish::class, ['version_name' => 'GA4 events v1', 'notes' => 'رویدادها', 'user_confirmed' => true])->assertOk()->assertSee('"container_version_id":"3"');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'versions/3:publish'));
});

it('shows the changes on «تغییرات تگ منیجر» and keeps admins without the permission out', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    $proposal = GtmChangeProposal::factory()->create();

    livewire(ManageGtmChangeProposals::class)->assertOk()
        ->assertSee(['CE - add_to_cart', 'تریگر', 'اعمال در GTM'])
        ->mountTableAction('details', $proposal)
        ->assertMountedActionModalSee(['customEvent', 'تاریخچهٔ وضعیت']);

    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin');
    $this->get('/admin/marketing/gtm-changes')->assertForbidden();
});
