<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ChangeMarketingSuggestionStatus;
use App\Modules\Seo\Enums\MarketingArea;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Enums\MarketingSuggestionFixer;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Filament\Pages\MarketingAiVisibilityPage;
use App\Modules\Seo\Filament\Pages\MarketingAnalyticsEventsPage;
use App\Modules\Seo\Filament\Pages\MarketingCategoriesPage;
use App\Modules\Seo\Filament\Pages\MarketingEcommerceSeoPage;
use App\Modules\Seo\Filament\Pages\MarketingEntertainingMarketingPage;
use App\Modules\Seo\Filament\Pages\MarketingGoogleStackDataGathererPage;
use App\Modules\Seo\Filament\Pages\MarketingGoogleTrendsPage;
use App\Modules\Seo\Filament\Pages\MarketingGuideContentPage;
use App\Modules\Seo\Filament\Pages\MarketingHomepageLayoutPage;
use App\Modules\Seo\Filament\Pages\MarketingInternalLinksPage;
use App\Modules\Seo\Filament\Pages\MarketingKeywordStrategyPage;
use App\Modules\Seo\Filament\Pages\MarketingLandingPagesPage;
use App\Modules\Seo\Filament\Pages\MarketingPageSpeedPage;
use App\Modules\Seo\Filament\Pages\MarketingPricingStrategyPage;
use App\Modules\Seo\Filament\Pages\MarketingProfitUnitEconomicsPage;
use App\Modules\Seo\Filament\Pages\MarketingPsychologyPage;
use App\Modules\Seo\Filament\Pages\MarketingSalesGrowthPage;
use App\Modules\Seo\Filament\Pages\MarketingSearchFiltersPage;
use App\Modules\Seo\Filament\Pages\MarketingSitemapPage;
use App\Modules\Seo\Filament\Pages\MarketingTagManagerPage;
use App\Modules\Seo\Filament\Resources\GuideSuggestions\Pages\ManageGuideSuggestions;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages\ManageMarketingSuggestions;
use App\Modules\Seo\Filament\Widgets\MarketingDatasetChart;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\MarketingAssignSuggestions;
use App\Modules\Seo\Mcp\Tools\MarketingGetAnalysis;
use App\Modules\Seo\Mcp\Tools\MarketingGetContext;
use App\Modules\Seo\Mcp\Tools\MarketingGetSuggestion;
use App\Modules\Seo\Mcp\Tools\MarketingListAdmins;
use App\Modules\Seo\Mcp\Tools\MarketingListSuggestions;
use App\Modules\Seo\Mcp\Tools\MarketingSaveAnalysis;
use App\Modules\Seo\Mcp\Tools\MarketingSaveSuggestions;
use App\Modules\Seo\Mcp\Tools\MarketingUpdateSuggestionStatus;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\MarketingSuggestionEvent;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Models\TagProposal;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;

use function Pest\Livewire\livewire;

/*
| Marketing skill runs on the server (hutana-marketing-analysis): every run of a marketing skill saves an analysis with
| its findings and datasets, its page in «بازاریابی» shows the latest run, and suggestions are saved against a run and
| move through statuses that never change the site.
*/

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function marketingRun(array $overrides = []): array
{
    return [
        'skill' => 'google-stack-data-gatherer',
        'idempotency_key' => 'google-stack-2026-12-09',
        'title' => 'داده‌های گوگل، ۲۸ روز',
        'summary' => 'سایت از ۳۰ آبان در گوگل دیده می‌شود.',
        'scope' => ['search'],
        'period_start' => '2026-11-09',
        'period_end' => '2026-12-06',
        'sources' => [['tool' => 'gsc_query_performance', 'window_start' => '2026-11-09', 'window_end' => '2026-12-06', 'captured_at' => '2026-12-09T20:00:00Z']],
        'gaps' => [['source' => 'ga4', 'reason' => 'Not connected.']],
        'sections' => [[
            'area' => 'search',
            'title' => 'عملکرد جستجو',
            'findings' => [[
                'id' => 'search-1',
                'severity' => 'high',
                'title' => 'نمایش کم',
                'detail' => '۳۵ نمایش در ۲۸ روز.',
                'basis' => 'observed',
                'metrics' => [['name' => 'impressions', 'value' => 35]],
                'paths' => ['/'],
            ]],
        ]],
        'datasets' => [
            ['key' => 'totals', 'title' => 'جمع', 'kind' => 'stat', 'basis' => 'observed',
                'columns' => [['key' => 'label', 'label' => 'شاخص', 'type' => 'text'], ['key' => 'value', 'label' => 'مقدار', 'type' => 'number']],
                'rows' => [['label' => 'کلیک کل', 'value' => 1400]]],
            ['key' => 'top_pages', 'title' => 'صفحه‌های پرکلیک', 'kind' => 'bar', 'basis' => 'observed',
                'columns' => [['key' => 'path', 'label' => 'صفحه', 'type' => 'text'], ['key' => 'clicks', 'label' => 'کلیک', 'type' => 'number'], ['key' => 'ctr', 'label' => 'CTR', 'type' => 'percent']],
                'rows' => [['path' => '/categories', 'clicks' => 2, 'ctr' => 0.25]]],
        ],
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function marketingSuggestionSet(int $analysisId, array $overrides = []): array
{
    return [
        'analysis_id' => $analysisId,
        'idempotency_key' => 'suggestions-2026-12-09',
        'items' => [[
            'area' => 'search',
            'type' => 'title_rewrite',
            'fixer' => 'hutana-seo-optimize',
            'title' => 'عنوان صفحهٔ دسته‌ها را روشن‌تر کنید',
            'detail' => 'عبارت اصلی را اول عنوان بیاورید.',
            'priority' => 1,
            'impact' => 'high',
            'effort' => 'low',
            'target_path' => '/categories',
            'main_keyword' => 'دسته‌بندی محصولات آرایشی',
            'finding_refs' => ['search-1'],
            ...$overrides,
        ]],
    ];
}

beforeEach(fn () => Http::preventStrayRequests());

describe('analyses', function (): void {
    it('saves each run of a skill and answers a resend with the saved run instead of a copy', function (): void {
        HutanaSeoServer::tool(MarketingSaveAnalysis::class, marketingRun())->assertOk()->assertSee(['"replayed":false', '"skill":"google-stack-data-gatherer"', 'marketing/skills/google-stack-data-gatherer?analysis=']);
        HutanaSeoServer::tool(MarketingSaveAnalysis::class, marketingRun())->assertOk()->assertSee('"replayed":true');
        HutanaSeoServer::tool(MarketingSaveAnalysis::class, marketingRun(['idempotency_key' => 'google-stack-2026-12-10']))->assertOk();

        expect(MarketingAnalysis::query()->count())->toBe(2)
            ->and(MarketingAnalysis::latestOf(MarketingSkill::GoogleStackDataGatherer)?->getIdempotencyKey())->toBe('google-stack-2026-12-10')
            ->and(MarketingAnalysis::query()->first()?->dataset('top_pages')['rows'][0])->toEqualCanonicalizing(['path' => '/categories', 'clicks' => 2, 'ctr' => 0.25]);
    });

    it('refuses a reused key with other content, personal data, duplicate finding ids, datasets it cannot draw and unknown skills', function (array $overrides, ?string $code): void {
        MarketingAnalysis::factory()->create([MarketingAnalysis::COLUMN_IDEMPOTENCY_KEY => 'google-stack-2026-12-09']);

        HutanaSeoServer::tool(MarketingSaveAnalysis::class, marketingRun(['idempotency_key' => 'fresh-key-1', ...$overrides]))->assertHasErrors($code === null ? [] : [$code]);
        expect(MarketingAnalysis::query()->count())->toBe(1);
    })->with([
        'key reused' => [['idempotency_key' => 'google-stack-2026-12-09'], 'duplicate_key_mismatch'],
        'email' => [['summary' => 'مشتری ali@example.com شکایت کرد.'], 'personal_data'],
        'mobile in Persian digits' => [['summary' => 'تماس با ۰۹۱۲۱۲۳۴۵۶۷'], 'personal_data'],
        'duplicate finding id' => [['sections' => [
            ['area' => 'search', 'title' => 'الف', 'findings' => [['id' => 'x-1', 'severity' => 'low', 'title' => 'ا', 'detail' => 'ا', 'basis' => 'observed']]],
            ['area' => 'technical', 'title' => 'ب', 'findings' => [['id' => 'x-1', 'severity' => 'low', 'title' => 'ب', 'detail' => 'ب', 'basis' => 'observed']]],
        ]], 'duplicate_finding_id'],
        'chart without a number series' => [['datasets' => [['key' => 'pages', 'title' => 'صفحه‌ها', 'kind' => 'bar', 'basis' => 'observed',
            'columns' => [['key' => 'path', 'label' => 'صفحه', 'type' => 'text']], 'rows' => [['path' => '/']]]]], 'invalid_dataset'],
        'text in a number column' => [['datasets' => [['key' => 'pages', 'title' => 'صفحه‌ها', 'kind' => 'table', 'basis' => 'observed',
            'columns' => [['key' => 'clicks', 'label' => 'کلیک', 'type' => 'number']], 'rows' => [['clicks' => 'many']]]]], 'invalid_dataset'],
        'row key that is not a column' => [['datasets' => [['key' => 'pages', 'title' => 'صفحه‌ها', 'kind' => 'table', 'basis' => 'observed',
            'columns' => [['key' => 'clicks', 'label' => 'کلیک', 'type' => 'number']], 'rows' => [['views' => 3]]]]], 'invalid_dataset'],
        'unknown skill' => [['skill' => 'made-up-skill'], null],
    ]);

    it('tells the agent the latest run of every skill and its page', function (): void {
        $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::ProfitUnitEconomics)->create();

        HutanaSeoServer::tool(MarketingGetContext::class)->assertOk()
            ->assertSee(['"skill":"profit-unit-economics"', '"latest_analysis_id":'.$run->getId(), 'marketing/skills/profit-unit-economics', '"ga4":false']);
        HutanaSeoServer::tool(MarketingGetAnalysis::class, ['analysis_id' => $run->getId()])->assertOk()->assertSee(['"id":"search-1"', '"key":"top_pages"']);
        HutanaSeoServer::tool(MarketingGetAnalysis::class, ['analysis_id' => $run->getId() + 1])->assertHasErrors(['not_found']);
    });
});

describe('suggestions', function (): void {
    it('saves a set against a run, idempotently, and refuses findings the run does not have', function (): void {
        $run = MarketingAnalysis::factory()->create();

        HutanaSeoServer::tool(MarketingSaveSuggestions::class, marketingSuggestionSet($run->getId()))->assertOk()->assertSee(['"replayed":false', '"status":"proposed"', '"next_statuses":["approved","dismissed"]']);
        HutanaSeoServer::tool(MarketingSaveSuggestions::class, marketingSuggestionSet($run->getId()))->assertOk()->assertSee('"replayed":true');
        HutanaSeoServer::tool(MarketingSaveSuggestions::class, marketingSuggestionSet($run->getId(), ['title' => 'دیگر']))->assertHasErrors(['duplicate_key_mismatch']);
        HutanaSeoServer::tool(MarketingSaveSuggestions::class, [...marketingSuggestionSet($run->getId(), ['finding_refs' => ['search-9']]), 'idempotency_key' => 'suggestions-other'])
            ->assertHasErrors(['unknown_finding_ref']);
        HutanaSeoServer::tool(MarketingSaveSuggestions::class, [...marketingSuggestionSet($run->getId() + 1), 'idempotency_key' => 'suggestions-none'])->assertHasErrors(['not_found']);

        expect(MarketingSuggestion::query()->count())->toBe(1);
    });

    it('approves or marks applied only with the user\'s confirmation, logs every change, and changes nothing on a refusal', function (): void {
        $suggestion = MarketingSuggestion::factory()->create();
        $other = MarketingSuggestion::factory()->create();
        $ids = [$suggestion->getId(), $other->getId()];

        HutanaSeoServer::tool(MarketingUpdateSuggestionStatus::class, ['suggestion_ids' => $ids, 'status' => 'approved', 'note' => 'خوب است'])->assertHasErrors(['confirmation_required']);
        HutanaSeoServer::tool(MarketingUpdateSuggestionStatus::class, ['suggestion_ids' => $ids, 'status' => 'applied', 'note' => 'انجام شد', 'user_confirmed' => true])->assertHasErrors(['invalid_transition']);
        expect(MarketingSuggestionEvent::query()->count())->toBe(0);

        HutanaSeoServer::tool(MarketingUpdateSuggestionStatus::class, ['suggestion_ids' => $ids, 'status' => 'approved', 'note' => 'کاربر گفت بله', 'user_confirmed' => true])->assertOk();
        HutanaSeoServer::tool(MarketingUpdateSuggestionStatus::class, ['suggestion_ids' => [$other->getId()], 'status' => 'dismissed', 'note' => 'فعلاً نه'])->assertOk();
        HutanaSeoServer::tool(MarketingUpdateSuggestionStatus::class, ['suggestion_ids' => [$other->getId()], 'status' => 'applied', 'note' => 'x', 'user_confirmed' => true])->assertHasErrors(['invalid_transition']);

        expect($suggestion->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Approved)
            ->and($other->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Dismissed)
            ->and(MarketingSuggestionEvent::query()->where(MarketingSuggestionEvent::COLUMN_USER_CONFIRMED, true)->count())->toBe(2)
            ->and(MarketingSuggestionEvent::query()->count())->toBe(3);

        HutanaSeoServer::tool(MarketingListSuggestions::class, ['status' => 'approved'])->assertOk()->assertSee(['"suggestion_id":'.$suggestion->getId(), '"to":"approved"', '"user_confirmed":true']);
    });

    it('keeps the status log unchangeable', function (): void {
        $suggestion = MarketingSuggestion::factory()->create();
        app(ChangeMarketingSuggestionStatus::class)([$suggestion->getId()], MarketingSuggestionStatus::Dismissed, 'نه', 'agent:test');
        $event = MarketingSuggestionEvent::query()->sole();

        expect(fn () => $event->forceFill([MarketingSuggestionEvent::COLUMN_NOTE => 'دیگر'])->save())->toThrow(LogicException::class)
            ->and(fn () => $event->delete())->toThrow(LogicException::class);
    });
});

describe('fixing and assigning', function (): void {
    it('needs a skill as the fixer of every suggestion and hands a suggestion only to the skill that fixes it', function (): void {
        $run = MarketingAnalysis::factory()->create();
        $items = marketingSuggestionSet($run->getId())['items'];
        unset($items[0]['fixer']);

        HutanaSeoServer::tool(MarketingSaveSuggestions::class, [...marketingSuggestionSet($run->getId()), 'items' => $items])->assertHasErrors(['fixer']);
        HutanaSeoServer::tool(MarketingSaveSuggestions::class, marketingSuggestionSet($run->getId(), ['fixer' => 'manual']))->assertHasErrors(['fixer']);
        HutanaSeoServer::tool(MarketingSaveSuggestions::class, marketingSuggestionSet($run->getId(), ['fixer' => 'hutana-tags']))->assertOk()->assertSee('"fixer":"hutana-tags"');
        $suggestion = MarketingSuggestion::query()->sole();

        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $suggestion->getId(), 'for_skill' => 'hutana-tags'])->assertOk()
            ->assertSee(['"suggestion_id":'.$suggestion->getId(), '"suggested_by":"google-stack-data-gatherer"', '"assigned_admin":null']);
        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $suggestion->getId(), 'for_skill' => 'hutana-seo-optimize'])->assertHasErrors(['wrong_fixer']);
        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $suggestion->getId() + 1])->assertHasErrors(['not_found']);
    });

    it('assigns an active admin, and another fixer, only after the user chose them in chat', function (): void {
        $suggestion = MarketingSuggestion::factory()->create([MarketingSuggestion::COLUMN_FIXER => MarketingSuggestionFixer::Manual]);
        $admin = AdminUser::factory()->create([AdminUser::COLUMN_NAME => 'مریم', AdminUser::COLUMN_IS_ACTIVE => true]);
        $inactive = AdminUser::factory()->inactive()->create();

        HutanaSeoServer::tool(MarketingListAdmins::class, [])->assertOk()->assertSee(['"name":"مریم"'])->assertDontSee([$admin->getEmail(), '"admin_id":'.$inactive->getKey().',']);
        HutanaSeoServer::tool(MarketingAssignSuggestions::class, ['suggestion_ids' => [$suggestion->getId()], 'admin_id' => $admin->getKey()])->assertHasErrors(['confirmation_required']);
        HutanaSeoServer::tool(MarketingAssignSuggestions::class, ['suggestion_ids' => [$suggestion->getId()], 'admin_id' => $inactive->getKey(), 'user_confirmed' => true])->assertHasErrors(['admin_inactive']);
        expect($suggestion->fresh()->getAssignedAdminId())->toBeNull();

        HutanaSeoServer::tool(MarketingAssignSuggestions::class, ['suggestion_ids' => [$suggestion->getId()], 'admin_id' => $admin->getKey(), 'fixer' => 'hutana-seo-optimize', 'user_confirmed' => true])
            ->assertOk()->assertSee(['"name":"مریم"', '"fixer":"hutana-seo-optimize"', '"status":"proposed"']);
        HutanaSeoServer::tool(MarketingListSuggestions::class, ['assigned_admin_id' => $admin->getKey(), 'fixer' => 'hutana-seo-optimize'])->assertOk()->assertSee('"suggestion_id":'.$suggestion->getId());
    });

    it('hands a guide suggestion to hutana-article-researcher, which hutana-guide-content can still read', function (): void {
        $guide = MarketingSuggestion::factory()->create([MarketingSuggestion::COLUMN_FIXER => MarketingSuggestionFixer::GuideContent]);
        $admin = AdminUser::factory()->create([AdminUser::COLUMN_IS_ACTIVE => true]);

        HutanaSeoServer::tool(MarketingAssignSuggestions::class, ['suggestion_ids' => [$guide->getId()], 'admin_id' => $admin->getKey(), 'fixer' => 'hutana-article-researcher', 'user_confirmed' => true])
            ->assertOk()->assertSee('"fixer":"hutana-article-researcher"');

        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $guide->getId(), 'for_skill' => 'hutana-article-researcher'])->assertOk();
        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $guide->getId(), 'for_skill' => 'hutana-guide-content'])->assertOk();
        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $guide->getId(), 'for_skill' => 'hutana-seo-optimize'])->assertHasErrors(['wrong_fixer']);
        expect($guide->fresh()->getFixer())->toBe(MarketingSuggestionFixer::ArticleResearcher);
    });

    it('shows each suggestion\'s #id, fixer and admin on «پیشنهادها» and lets a reviewer assign it', function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
        $suggestion = MarketingSuggestion::factory()->create([MarketingSuggestion::COLUMN_FIXER => MarketingSuggestionFixer::Tags]);
        $admin = AdminUser::factory()->create([AdminUser::COLUMN_NAME => 'علی', AdminUser::COLUMN_IS_ACTIVE => true]);

        livewire(ManageMarketingSuggestions::class)
            ->assertSee(['#'.$suggestion->getId(), 'hutana-tags', 'بدون مسئول'])
            ->callTableAction('assign', $suggestion, ['admin' => $admin->getKey(), 'fixer' => 'hutana-homepage-layout'])
            ->assertHasNoTableActionErrors()
            ->assertSee(['علی', 'hutana-homepage-layout']);

        expect($suggestion->fresh())->getAssignedAdminId()->toBe($admin->getKey())->getFixer()->toBe(MarketingSuggestionFixer::HomepageLayout);
    });

    it('lists the newest suggestion first on «پیشنهادها», whatever its priority', function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
        $older = MarketingSuggestion::factory()->create([MarketingSuggestion::COLUMN_PRIORITY => 1]);
        $newer = MarketingSuggestion::factory()->create([MarketingSuggestion::COLUMN_PRIORITY => 3]);

        livewire(ManageMarketingSuggestions::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    });

    it('lists only the guides hutana-guide-content or hutana-article-researcher fix on «پیشنهاد راهنماها», with the same status actions', function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
        $guide = MarketingSuggestion::factory()->create([
            MarketingSuggestion::COLUMN_FIXER => MarketingSuggestionFixer::GuideContent,
            MarketingSuggestion::COLUMN_AREA => MarketingArea::Content,
            MarketingSuggestion::COLUMN_TYPE => 'guide_page',
            MarketingSuggestion::COLUMN_TITLE => 'راهنما: نیاسینامید چیست؟',
            MarketingSuggestion::COLUMN_TARGET_PATH => '/pages/niacinamide-guide',
        ]);
        $researched = MarketingSuggestion::factory()->create([MarketingSuggestion::COLUMN_FIXER => MarketingSuggestionFixer::ArticleResearcher]);
        $title = MarketingSuggestion::factory()->create();

        HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $guide->getId(), 'for_skill' => 'hutana-guide-content'])->assertOk();

        livewire(ManageGuideSuggestions::class)
            ->assertCanSeeTableRecords([$guide, $researched])
            ->assertCanNotSeeTableRecords([$title])
            ->callTableAction('approved', $guide, ['note' => 'صفحهٔ پیش‌نویس ساخته شد'])
            ->assertHasNoTableActionErrors();

        expect($guide->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Approved);
    });
});

describe('panel', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    });

    it('shows the latest run of a skill on its page as stat cards, charts and tables, and an earlier run on request', function (): void {
        $earlier = MarketingAnalysis::factory()->create([MarketingAnalysis::COLUMN_TITLE => 'اجرای قدیمی']);
        HutanaSeoServer::tool(MarketingSaveAnalysis::class, marketingRun())->assertOk();

        livewire(MarketingGoogleStackDataGathererPage::class)->assertOk()
            ->assertSee(['داده‌های گوگل، ۲۸ روز', 'کلیک کل', '۱٬۴۰۰', 'صفحه‌های پرکلیک', '/categories', '۲۵٫۰٪', 'نمایش کم', 'اندازه‌گیری‌شده'])
            ->assertSeeHtml(str_replace('\\', '\\\\', MarketingDatasetChart::class))
            ->assertSee('اجراهای قبلی')
            ->assertDontSee($earlier->getSummary());
        livewire(MarketingGoogleStackDataGathererPage::class, ['analysis' => $earlier->getId()])->assertSee($earlier->getSummary());
        livewire(MarketingProfitUnitEconomicsPage::class)->assertOk()->assertSee('هنوز اجرایی از این مهارت ذخیره نشده است');
        livewire(MarketingLandingPagesPage::class)->assertOk()->assertSee(['صفحات فرود', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingKeywordStrategyPage::class)->assertOk()->assertSee(['راهبرد کلمات کلیدی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingGuideContentPage::class)->assertOk()->assertSee(['راهنماهای آموزشی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingCategoriesPage::class)->assertOk()->assertSee(['مدیریت دسته‌بندی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingHomepageLayoutPage::class)->assertOk()->assertSee(['صفحهٔ اصلی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingInternalLinksPage::class)->assertOk()->assertSee(['لینک‌سازی داخلی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingSitemapPage::class)->assertOk()->assertSee(['نقشهٔ سایت', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingSearchFiltersPage::class)->assertOk()->assertSee(['فیلترهای جستجو', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingPageSpeedPage::class)->assertOk()->assertSee(['سرعت سایت', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingAiVisibilityPage::class)->assertOk()->assertSee(['دیده‌شدن در هوش مصنوعی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingEcommerceSeoPage::class)->assertOk()->assertSee(['سئوی فروشگاهی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingAnalyticsEventsPage::class)->assertOk()->assertSee(['رویدادهای آنالیتیکس', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingTagManagerPage::class)->assertOk()->assertSee(['کانتینر تگ منیجر', 'هنوز اجرایی از این مهارت ذخیره نشده است'])
            ->mountAction('guide')->assertMountedActionModalSee(['Export container', 'firingTriggerId', 'Submit → Publish']);
        livewire(MarketingPsychologyPage::class)->assertOk()->assertSee(['روان‌شناسی بازاریابی', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingSalesGrowthPage::class)->assertOk()->assertSee(['فروش و افزایش سفارش', 'هنوز اجرایی از این مهارت ذخیره نشده است']);
        livewire(MarketingPricingStrategyPage::class)->assertOk()->assertSee(['راهبرد قیمت‌گذاری', 'هنوز اجرایی از این مهارت ذخیره نشده است'])
            ->mountAction('guide')->assertMountedActionModalSee(['قیمت مصرف‌کننده', 'شاخص قیمت']);
        livewire(MarketingEntertainingMarketingPage::class)->assertOk()->assertSee(['بازاریابی سرگرم‌کننده', 'هنوز اجرایی از این مهارت ذخیره نشده است'])
            ->mountAction('guide')->assertMountedActionModalSee(['سطح شاهد', 'مسیر تا سبد']);
        $this->get('/admin/marketing/analyses')->assertOk()->assertSee('اجرای قدیمی');
    });

    it('shows a Google Trends run in the demand area on «روندهای گوگل»', function (): void {
        livewire(MarketingGoogleTrendsPage::class)->assertOk()->assertSee(['روندهای گوگل', 'هنوز اجرایی از این مهارت ذخیره نشده است']);

        HutanaSeoServer::tool(MarketingSaveAnalysis::class, marketingRun([
            'skill' => 'hutana-google-trends',
            'idempotency_key' => 'hutana-google-trends-2026-12-11',
            'title' => 'روندهای گوگل، ۵ سال',
            'scope' => ['demand'],
            'sources' => [['tool' => 'google_trends_chrome', 'window_start' => '2021-12-11', 'window_end' => '2026-12-11', 'captured_at' => '2026-12-11T08:00:00Z', 'note' => 'geo IR, relative 0–100']],
            'sections' => [[
                'area' => 'demand',
                'title' => 'تقویم فصلی',
                'findings' => [['id' => 'demand-1', 'severity' => 'high', 'title' => 'اوج ضد آفتاب در خرداد', 'detail' => 'افزایش از اواخر فروردین.', 'basis' => 'observed']],
            ]],
        ]))->assertOk()->assertSee('"skill":"hutana-google-trends"');

        livewire(MarketingGoogleTrendsPage::class)->assertOk()->assertSee(['روندهای گوگل، ۵ سال', 'اوج ضد آفتاب در خرداد', 'تقاضا، روند و فصل']);
    });

    it('names on each suggestion the exact skill that suggested it, filters by it, and names every skill in the guide', function (): void {
        $landing = MarketingSuggestion::factory()->for(MarketingAnalysis::factory()->forSkill(MarketingSkill::LandingPages), 'analysis')->create();
        $speed = MarketingSuggestion::factory()->for(MarketingAnalysis::factory()->forSkill(MarketingSkill::PageSpeed), 'analysis')->create();

        livewire(ManageMarketingSuggestions::class)
            ->assertSee(['hutana-landing-pages', 'hutana-page-speed'])
            ->filterTable('skill', 'hutana-page-speed')
            ->assertCanSeeTableRecords([$speed])
            ->assertCanNotSeeTableRecords([$landing])
            ->mountAction('guide')
            ->assertMountedActionModalSee([...array_column(MarketingSkill::cases(), 'value'), 'hutana-seo-optimize', 'hutana-tags']);

        livewire(ManageMarketingSuggestions::class)->mountTableAction('details', $landing)->assertMountedActionModalSee(['hutana-landing-pages', 'صفحات فرود']);
    });

    it('isolates each English run of a suggestion, so a GTM click path and a regex read in the right order', function (): void {
        $suggestion = MarketingSuggestion::factory()->create([
            MarketingSuggestion::COLUMN_DETAIL => "متغیرها: Variables ← Built-In Variables ← Save.\n- نام CE - account ← ^(login|sign_up)$ و تیک Use regex matching (Workspace پیش‌فرض) <b>",
        ]);

        livewire(ManageMarketingSuggestions::class)->mountTableAction('details', $suggestion)->assertMountedActionModalSeeHtml([
            '<bdi dir="ltr">Variables</bdi> ← <bdi dir="ltr">Built-In Variables</bdi> ← <bdi dir="ltr">Save</bdi>.',
            '<bdi dir="ltr">CE - account</bdi> ← <bdi dir="ltr">^(login|sign_up)$</bdi> و تیک <bdi dir="ltr">Use regex matching</bdi>',
            '(<bdi dir="ltr">Workspace</bdi> پیش‌فرض) <bdi dir="ltr">&lt;b&gt;</bdi>',
        ]);
    });

    it('lets only admins with Approve:MarketingSuggestion change a status, and keeps other admins out of the pages', function (): void {
        $suggestion = MarketingSuggestion::factory()->create();

        livewire(ManageMarketingSuggestions::class)
            ->callTableAction('approved', $suggestion, ['note' => 'در پنل تأیید شد'])
            ->assertHasNoTableActionErrors();
        expect($suggestion->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Approved)
            ->and(MarketingSuggestionEvent::query()->sole()->getActor())->toStartWith('admin:');

        $editor = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
        expect(fn () => app(ChangeMarketingSuggestionStatus::class)([$suggestion->getId()], MarketingSuggestionStatus::Applied, 'x', 'admin', $editor))
            ->toThrow(MarketingRecordRefused::class);
        $this->actingAs($editor, 'admin');
        $this->get('/admin/marketing/suggestions')->assertForbidden();
        $this->get('/admin/marketing/skills/google-stack-data-gatherer')->assertForbidden();
    });

    it('deletes a suggestion with its status history after the confirmation', function (): void {
        $suggestion = MarketingSuggestion::factory()->create();
        app(ChangeMarketingSuggestionStatus::class)([$suggestion->getId()], MarketingSuggestionStatus::Approved, 'تأیید شد', 'admin', auth('admin')->user());
        $kept = MarketingSuggestion::factory()->create();

        livewire(ManageMarketingSuggestions::class)
            ->mountTableAction('delete', $suggestion)
            ->assertMountedActionModalSee(['حذف پیشنهاد', 'این پیشنهاد و تاریخچهٔ وضعیتش برای همیشه حذف شود؟'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        expect(MarketingSuggestion::query()->pluck(MarketingSuggestion::COLUMN_ID)->all())->toBe([$kept->getId()])
            ->and(MarketingSuggestionEvent::query()->count())->toBe(0);
    });

    it('deletes a staged change, and an applied SEO field change keeps its logged change', function (): void {
        $tag = TagProposal::factory()->create();
        $pending = SeoProposal::factory()->create();
        $logged = SeoProposal::factory()->create();
        SeoChange::query()->create([
            SeoChange::COLUMN_SEO_PROPOSAL_ID => $logged->getId(),
            SeoChange::COLUMN_ENTITY_TYPE => $logged->getEntityType()->value,
            SeoChange::COLUMN_ENTITY_ID => $logged->getEntityId(),
            SeoChange::COLUMN_FIELD => $logged->getField(),
            SeoChange::COLUMN_URL => $logged->getUrl(),
            SeoChange::COLUMN_BEFORE => $logged->getBefore(),
            SeoChange::COLUMN_AFTER => $logged->getAfter(),
            SeoChange::COLUMN_PROPOSED_BY => $logged->getProposedBy(),
            SeoChange::COLUMN_APPROVED_VIA => SeoChange::VIA_CHAT,
        ]);

        livewire(ManageMarketingSuggestions::class)
            ->callTableAction('delete', MarketingSuggestion::query()->find($tag->getId()))
            ->callTableAction('delete', MarketingSuggestion::query()->find($pending->getId()))
            ->callTableAction('delete', MarketingSuggestion::query()->find($logged->getId()))
            ->assertHasNoTableActionErrors();

        expect(MarketingSuggestion::query()->count())->toBe(0)
            ->and(SeoChange::query()->sole()->getSeoProposalId())->toBeNull();
    });

    it('hides deleting from admins without Delete:MarketingSuggestion', function (): void {
        $suggestion = MarketingSuggestion::factory()->create();
        $viewer = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
        $viewer->givePermissionTo([Permission::findOrCreate('ViewAny:MarketingSuggestion', 'admin'), Permission::findOrCreate('View:MarketingSuggestion', 'admin')]);
        $this->actingAs($viewer, 'admin');

        livewire(ManageMarketingSuggestions::class)
            ->assertTableActionHidden('delete', $suggestion);

        expect($suggestion->fresh())->not->toBeNull();
    });
});
