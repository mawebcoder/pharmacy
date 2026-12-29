<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Search\Jobs\SyncSearchSynonyms;
use App\Modules\Search\Models\SearchLog;
use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Actions\ApplySynonymProposal;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SearchApplySynonymProposals;
use App\Modules\Seo\Mcp\Tools\SearchListSynonymMaterial;
use App\Modules\Seo\Mcp\Tools\SearchStageSynonymProposals;
use App\Modules\Seo\Models\SynonymProposal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;

/*
| Search synonyms through the SEO MCP server (hutana-search-synonyms, 2026-12-07): the agent reads the catalog names and
| searches without results, stages synonym groups to add or remove, shows the user the plan, and applies it with
| search_apply_synonym_proposals only after the user's yes in chat (or an admin approves it in the admin). Applying
| writes search_synonyms and queues SyncSearchSynonyms, which sends them to Meilisearch.
*/

function synonymGroup(string $term, array $synonyms, array $overrides = []): array
{
    return ['items' => [['action' => 'add', 'term' => $term, 'synonyms' => $synonyms, 'rationale' => 'نام فارسی و انگلیسی.', ...$overrides]]];
}

beforeEach(function (): void {
    Http::preventStrayRequests();
    Queue::fake();
});

it('stages a group without changing the search, then adds it and sends it to the index after the user confirms', function (): void {
    HutanaSeoServer::tool(SearchStageSynonymProposals::class, synonymGroup('سرم', ['serum', 'سرم پوست']))->assertOk();

    expect(SearchSynonym::query()->count())->toBe(0);
    Queue::assertNothingPushed();

    $proposal = SynonymProposal::query()->sole();
    HutanaSeoServer::tool(SearchApplySynonymProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee('"status":"applied"');

    $group = SearchSynonym::query()->sole();
    expect($group->getTerm())->toBe('سرم')
        ->and($group->getSynonyms())->toBe(['serum', 'سرم پوست'])
        ->and($group->isOneWay())->toBeFalse()
        ->and($proposal->fresh()->getSearchSynonymId())->toBe($group->getId())
        ->and($proposal->fresh()->getReviewNote())->toBe('user-confirmed-in-chat');
    Queue::assertPushed(SyncSearchSynonyms::class);

    HutanaSeoServer::tool(SearchApplySynonymProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee(['refused', 'not_pending']);
});

it('adds only the new synonyms to the group with the same term', function (): void {
    $group = SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'شیلاندر', SearchSynonym::COLUMN_SYNONYMS => ['shilander']]);

    HutanaSeoServer::tool(SearchStageSynonymProposals::class, synonymGroup('شیلاندر', ['Shilander']))->assertHasErrors(['no_change']);
    HutanaSeoServer::tool(SearchStageSynonymProposals::class, synonymGroup('شیلاندر', ['shilander', 'شیلندر']))->assertOk();

    $proposal = SynonymProposal::query()->sole();
    expect($proposal->getSearchSynonymId())->toBe($group->getId())->and($proposal->getSynonyms())->toBe(['شیلندر']);

    expect(app(ApplySynonymProposal::class)($proposal, null))->toBe(SeoProposalStatus::Applied)
        ->and($group->fresh()->getSynonyms())->toBe(['shilander', 'شیلندر']);
});

it('refuses a group that breaks the rules, and stores nothing', function (array $item, string $code): void {
    SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'ضد آفتاب', SearchSynonym::COLUMN_SYNONYMS => ['sunscreen', 'sunblock']]);

    HutanaSeoServer::tool(SearchStageSynonymProposals::class, ['items' => array_map(fn (array $one): array => ['action' => 'add', 'rationale' => 'آزمون.', ...$one], $item)])
        ->assertHasErrors([$code]);

    expect(SynonymProposal::query()->count())->toBe(0);
})->with([
    'an empty group' => [[['term' => 'سرم', 'synonyms' => []]], 'validation_failed'],
    'no term' => [[['term' => ' ', 'synonyms' => ['serum']]], 'validation_failed'],
    'spellings the search already reads as one' => [[['term' => 'کافئین', 'synonyms' => ['کافیین']]], 'already_equal'],
    'a half-space variant' => [[['term' => 'آبرسان', 'synonyms' => ['ضدآفتاب', 'ضد آفتاب']]], 'already_equal'],
    'a phrase that is too long' => [[['term' => 'سرم', 'synonyms' => [str_repeat('سرم ', 16)]]], 'length_out_of_range'],
    'a health claim' => [[['term' => 'ضد جوش', 'synonyms' => ['درمان جوش']]], 'ymyl_claim'],
    'a group an existing one holds' => [[['term' => 'sunblock', 'synonyms' => ['sunscreen']]], 'duplicate_value'],
    'the same term twice in a call' => [[['term' => 'سرم', 'synonyms' => ['serum']], ['term' => 'سرم', 'synonyms' => ['سرم صورت']]], 'duplicate_value'],
    'the other direction for an existing group' => [[['term' => 'ضد آفتاب', 'synonyms' => ['کرم ضد آفتاب'], 'is_one_way' => true]], 'validation_failed'],
]);

it('refuses a second proposal for a term that is still pending', function (): void {
    SynonymProposal::factory()->create();

    HutanaSeoServer::tool(SearchStageSynonymProposals::class, synonymGroup('سرم', ['serum']))->assertHasErrors(['pending_exists']);
});

it('stages the removal of a group and removes it only when applied', function (): void {
    $group = SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'کرم', SearchSynonym::COLUMN_SYNONYMS => ['cream']]);

    HutanaSeoServer::tool(SearchStageSynonymProposals::class, ['items' => [['action' => 'remove', 'search_synonym_id' => 999_999, 'rationale' => 'حذف.']]])->assertHasErrors(['not_found']);
    HutanaSeoServer::tool(SearchStageSynonymProposals::class, ['items' => [['action' => 'remove', 'search_synonym_id' => $group->getId(), 'rationale' => 'بی‌اثر.']]])->assertOk();

    expect(SearchSynonym::query()->whereKey($group->getId())->exists())->toBeTrue();
    HutanaSeoServer::tool(SearchStageSynonymProposals::class, ['items' => [['action' => 'remove', 'search_synonym_id' => $group->getId(), 'rationale' => 'بی‌اثر.']]])->assertHasErrors(['pending_exists']);

    HutanaSeoServer::tool(SearchApplySynonymProposals::class, ['proposal_ids' => [SynonymProposal::query()->sole()->getId()]])->assertSee('"status":"applied"');

    expect(SearchSynonym::query()->whereKey($group->getId())->exists())->toBeFalse()
        ->and(SynonymProposal::query()->sole()->getTerm())->toBe('کرم');
    Queue::assertPushed(SyncSearchSynonyms::class);
});

it('marks a removal stale and keeps the group when the group was edited after it was proposed', function (): void {
    $group = SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'کرم', SearchSynonym::COLUMN_SYNONYMS => ['cream']]);
    $proposal = SynonymProposal::factory()->removing($group)->create();
    $group->setSynonyms(['cream', 'creme'])->save();

    HutanaSeoServer::tool(SearchApplySynonymProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee('"status":"stale"');

    expect($proposal->fresh()->getStatus())->toBe(SeoProposalStatus::Stale)
        ->and($group->fresh())->not->toBeNull();
});

it('marks a new group stale when its term was added in the admin after it was proposed', function (): void {
    $proposal = SynonymProposal::factory()->create();
    SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'سرم', SearchSynonym::COLUMN_SYNONYMS => ['serum']]);

    expect(app(ApplySynonymProposal::class)($proposal, null))->toBe(SeoProposalStatus::Stale)
        ->and(SearchSynonym::query()->count())->toBe(1);
});

it('sends mutual groups both ways and one-way groups from the term only to every search index', function (): void {
    config(['scout.driver' => 'meilisearch']);
    SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'سرم', SearchSynonym::COLUMN_SYNONYMS => ['serum']]);
    SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'ضد لک', SearchSynonym::COLUMN_SYNONYMS => ['روشن کننده'], SearchSynonym::COLUMN_IS_ONE_WAY => true]);

    $index = Mockery::mock(Indexes::class);
    $index->shouldReceive('updateSynonyms')->times(5)->with([
        'serum' => ['سرم'],
        'سرم' => ['serum'],
        'ضد لک' => ['روشن کننده'],
    ])->andReturn([]);
    $this->mock(Client::class)->shouldReceive('index')->times(5)->andReturn($index);

    app()->call([new SyncSearchSynonyms, 'handle']);
});

it('gives the agent names, spellings the search already joins, synonyms and zero-result searches without who searched', function (): void {
    Product::factory()->active()->withVariants()->create([Product::COLUMN_NAME_FA => 'سرم کافئین شیلاندر']);
    Product::factory()->active()->withVariants()->create([Product::COLUMN_NAME_FA => 'شامپو کافیین']);
    Brand::factory()->create([Brand::COLUMN_NAME_FA => 'جولیتا اُستی', Brand::COLUMN_NAME_EN => 'Giulietta Osti']);
    SearchSynonym::factory()->create([SearchSynonym::COLUMN_TERM => 'سرم', SearchSynonym::COLUMN_SYNONYMS => ['serum']]);

    foreach (['جولیتا استی', 'جولیتا استی', '09121234567', 'کرم'] as $query) {
        (new SearchLog)->setQuery($query)->setNormalizedQuery($query)->setResultsCount($query === 'کرم' ? 3 : 0)->setCustomerId(7)->save();
    }

    HutanaSeoServer::tool(SearchListSynonymMaterial::class, [])
        ->assertOk()
        ->assertSee(['"source":"product"', '"name_fa":"جولیتا اُستی"', '"spellings":["کافئین","کافیین"]', '"term":"سرم"', '"query":"جولیتا استی"', '"searches":2'])
        ->assertDontSee(['09121234567', '"customer_id"', '"query":"کرم"']);
});

it('lets only admins with Approve:SynonymProposal approve on «پیشنهادها» in the admin', function (): void {
    $editor = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
    $proposal = SynonymProposal::factory()->create();

    expect(fn () => app(ApplySynonymProposal::class)($proposal, $editor))->toThrow(SeoProposalRefused::class);
    $this->actingAs($editor, 'admin')->get('/admin/marketing/suggestions')->assertForbidden();

    $admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create();
    $this->actingAs($admin, 'admin')->get('/admin/marketing/suggestions')->assertOk()->assertSee('سرم');
    expect(app(ApplySynonymProposal::class)($proposal, $admin))->toBe(SeoProposalStatus::Applied);
});
