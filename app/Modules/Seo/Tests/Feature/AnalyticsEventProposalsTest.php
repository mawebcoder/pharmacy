<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ChangeAnalyticsEventProposalStatus;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Filament\Pages\MarketingAnalyticsAttributionCroPage;
use App\Modules\Seo\Filament\Pages\MarketingAnalyticsEventsPage;
use App\Modules\Seo\Filament\Pages\MarketingOverview;
use App\Modules\Seo\Filament\Resources\AnalyticsEventProposals\Pages\ManageAnalyticsEventProposals;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages\ManageMarketingSuggestions;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\AnalyticsListEventProposals;
use App\Modules\Seo\Mcp\Tools\AnalyticsStageEventProposals;
use App\Modules\Seo\Mcp\Tools\AnalyticsUpdateEventProposalStatus;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\AnalyticsEventProposalChange;
use App\Modules\Seo\Models\MarketingAnalysis;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

/*
| GA4 event proposals (hutana-analytics-events, owner 2026-12-10): a run stages the events the user agreed to, each
| proposed; they are approved by the user in chat or an admin in «پیشنهاد رویدادها», every change kept in their history,
| and built in the code only once approved. The marketing pages each have a «راهنما» panel.
*/

/**
 * @param  array<string, mixed>  $overrides  for the first event
 * @return array<string, mixed>
 */
function analyticsEventSet(int $analysisId, array $overrides = []): array
{
    return [
        'analysis_id' => $analysisId,
        'idempotency_key' => 'analytics-events-2026-12-10',
        'items' => [
            [
                'event_name' => 'add_to_cart',
                'stage' => 'cart',
                'trigger' => 'افزودن موفق یک محصول به سبد',
                'source_file' => 'app/Modules/Cart/Livewire/CartState.php',
                'target_path' => '/products',
                'parameters' => [['name' => 'currency', 'value' => 'USD (تومان)'], ['name' => 'items', 'value' => 'محصول افزوده‌شده']],
                'question' => 'کدام محصول‌ها به سبد می‌روند ولی خریده نمی‌شوند؟',
                'evidence' => 'هیچ رویدادی ارسال نمی‌شود (event-1).',
                'priority' => 1,
                'effort' => 'low',
                ...$overrides,
            ],
            [
                'event_name' => 'purchase',
                'stage' => 'purchase',
                'trigger' => 'نمایش سفارش پرداخت‌شده',
                'parameters' => [['name' => 'transaction_id', 'value' => 'شمارهٔ سفارش']],
                'question' => 'درآمد هر کانال چقدر است؟',
                'evidence' => 'خرید سنجیده نمی‌شود (event-2).',
                'is_key_event' => true,
                'priority' => 1,
                'effort' => 'medium',
            ],
        ],
    ];
}

beforeEach(fn () => Http::preventStrayRequests());

describe('staging and statuses', function (): void {
    it('stages a run\'s events as proposed, answers a resend with the staged set, and refuses events already proposed', function (): void {
        $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::AnalyticsEvents)->create();

        HutanaSeoServer::tool(AnalyticsStageEventProposals::class, analyticsEventSet($run->getId()))->assertOk()
            ->assertSee(['"replayed":false', '"event_name":"add_to_cart"', '"status":"proposed"', '"is_key_event":true', 'marketing/analytics-events']);
        HutanaSeoServer::tool(AnalyticsStageEventProposals::class, analyticsEventSet($run->getId()))->assertOk()->assertSee('"replayed":true');
        HutanaSeoServer::tool(AnalyticsStageEventProposals::class, analyticsEventSet($run->getId(), ['trigger' => 'دیگر']))->assertHasErrors(['duplicate_key_mismatch']);
        HutanaSeoServer::tool(AnalyticsStageEventProposals::class, [...analyticsEventSet($run->getId()), 'idempotency_key' => 'analytics-events-again'])->assertHasErrors(['already_proposed']);

        expect(AnalyticsEventProposal::query()->count())->toBe(2)
            ->and(AnalyticsEventProposal::query()->where(AnalyticsEventProposal::COLUMN_EVENT_NAME, 'add_to_cart')->sole()->getParameters()[0])->toBe(['name' => 'currency', 'value' => 'USD (تومان)']);
    });

    it('refuses personal data, reserved names and unknown runs, staging nothing', function (array $overrides, ?string $code): void {
        $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::AnalyticsEvents)->create();

        HutanaSeoServer::tool(AnalyticsStageEventProposals::class, analyticsEventSet($overrides['analysis_id'] ?? $run->getId(), array_diff_key($overrides, ['analysis_id' => true])))
            ->assertHasErrors($code === null ? [] : [$code]);
        expect(AnalyticsEventProposal::query()->count())->toBe(0);
    })->with([
        'mobile in a parameter' => [['parameters' => [['name' => 'phone', 'value' => '۰۹۱۲۱۲۳۴۵۶۷']]], 'personal_data'],
        'reserved prefix' => [['event_name' => 'ga_add_to_cart'], null],
        'unknown run' => [['analysis_id' => 999], 'not_found'],
    ]);

    it('approves or marks applied only with the user\'s yes, keeps every change in the history, and changes nothing on a refusal', function (): void {
        $proposal = AnalyticsEventProposal::factory()->create();
        $other = AnalyticsEventProposal::factory()->create([AnalyticsEventProposal::COLUMN_EVENT_NAME => 'purchase']);
        $ids = [$proposal->getId(), $other->getId()];

        HutanaSeoServer::tool(AnalyticsUpdateEventProposalStatus::class, ['proposal_ids' => $ids, 'status' => 'approved', 'note' => 'خوب است'])->assertHasErrors(['confirmation_required']);
        HutanaSeoServer::tool(AnalyticsUpdateEventProposalStatus::class, ['proposal_ids' => $ids, 'status' => 'applied', 'note' => 'منتشر شد', 'user_confirmed' => true])->assertHasErrors(['invalid_transition']);
        expect(AnalyticsEventProposalChange::query()->count())->toBe(0);

        HutanaSeoServer::tool(AnalyticsUpdateEventProposalStatus::class, ['proposal_ids' => $ids, 'status' => 'approved', 'note' => 'کاربر گفت بله', 'user_confirmed' => true])->assertOk();
        HutanaSeoServer::tool(AnalyticsUpdateEventProposalStatus::class, ['proposal_ids' => [$proposal->getId()], 'status' => 'applied', 'note' => 'در Realtime دیده شد', 'user_confirmed' => true])->assertOk();
        HutanaSeoServer::tool(AnalyticsUpdateEventProposalStatus::class, ['proposal_ids' => [$other->getId()], 'status' => 'dismissed', 'note' => 'فعلاً نه'])->assertOk();

        expect($proposal->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Applied)
            ->and($other->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Dismissed)
            ->and($proposal->history()->pluck(AnalyticsEventProposalChange::COLUMN_TO_STATUS)->all())->toBe([MarketingSuggestionStatus::Approved, MarketingSuggestionStatus::Applied]);

        HutanaSeoServer::tool(AnalyticsListEventProposals::class, ['status' => 'applied'])->assertOk()
            ->assertSee(['"proposal_id":'.$proposal->getId(), '"to":"applied"', '"user_confirmed":true'])
            ->assertDontSee('"proposal_id":'.$other->getId());
    });

    it('lets a dismissed event be proposed again', function (): void {
        $run = MarketingAnalysis::factory()->forSkill(MarketingSkill::AnalyticsEvents)->create();
        $dismissed = AnalyticsEventProposal::factory()->create([AnalyticsEventProposal::COLUMN_STATUS => MarketingSuggestionStatus::Dismissed]);

        HutanaSeoServer::tool(AnalyticsStageEventProposals::class, analyticsEventSet($run->getId()))->assertOk();

        expect(AnalyticsEventProposal::query()->where(AnalyticsEventProposal::COLUMN_EVENT_NAME, $dismissed->getEventName())->count())->toBe(2);
    });

    it('keeps the history unchangeable', function (): void {
        $proposal = AnalyticsEventProposal::factory()->create();
        app(ChangeAnalyticsEventProposalStatus::class)([$proposal->getId()], MarketingSuggestionStatus::Dismissed, 'نه', 'agent:test');
        $change = AnalyticsEventProposalChange::query()->sole();

        expect(fn () => $change->forceFill([AnalyticsEventProposalChange::COLUMN_NOTE => 'دیگر'])->save())->toThrow(LogicException::class)
            ->and(fn () => $change->delete())->toThrow(LogicException::class);
    });
});

describe('the marketing panel', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    });

    it('lists the proposals with their details and lets an admin approve one, logged as the admin', function (): void {
        $proposal = AnalyticsEventProposal::factory()->create();

        livewire(ManageAnalyticsEventProposals::class)->assertOk()
            ->assertSee(['add_to_cart', 'سبد خرید', 'کدام محصول‌ها به سبد می‌روند ولی خریده نمی‌شوند؟'])
            ->mountTableAction('details', $proposal)
            ->assertMountedActionModalSee(['app/Modules/Cart/Livewire/CartState.php', 'currency', 'تاریخچهٔ وضعیت']);

        livewire(ManageAnalyticsEventProposals::class)
            ->callTableAction('approved', $proposal, ['note' => 'در پنل تأیید شد'])
            ->assertHasNoTableActionErrors();

        expect($proposal->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Approved)
            ->and(AnalyticsEventProposalChange::query()->sole()->getActor())->toStartWith('admin:');
    });

    it('keeps admins without the permission from reviewing and from the page', function (): void {
        $proposal = AnalyticsEventProposal::factory()->create();
        $editor = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();

        expect(fn () => app(ChangeAnalyticsEventProposalStatus::class)([$proposal->getId()], MarketingSuggestionStatus::Approved, 'x', 'admin', $editor))
            ->toThrow(MarketingRecordRefused::class);
        $this->actingAs($editor, 'admin');
        $this->get('/admin/marketing/analytics-events')->assertForbidden();
    });

    it('opens a «راهنما» panel on every kind of marketing page, saying where its data comes from, its technical names and their use', function (string $page, array $texts): void {
        livewire($page)->assertOk()->mountAction('guide')->assertMountedActionModalSee($texts);
    })->with([
        'a Search Console page' => [MarketingOverview::class, ['چهار کارت بالا', 'دو زبانهٔ پایین صفحه', 'داده از کجا می‌آید', 'BuildSearchConsoleSnapshot', 'searchAnalytics.query', 'impressions', 'چطور از این داده استفاده کنیم']],
        'a skill page' => [MarketingAnalyticsEventsPage::class, ['/hutana-analytics-events', 'اجراهای قبلی', 'اندازه‌گیری‌شده و برآورد', 'hutana-seo-prod', 'missing_steps']],
        'the GA4 skill page' => [MarketingAnalyticsAttributionCroPage::class, ['داده‌ها و نام فنی', 'نرخ تبدیل', 'sessionKeyEventRate', 'runReport', 'purchaseRevenue']],
        'the suggestions' => [ManageMarketingSuggestions::class, ['پیشنهادشده', 'تأیید و کنار گذاشتن', 'marketing_suggestions', 'before_text / after_text']],
        'the event proposals' => [ManageAnalyticsEventProposals::class, ['۱. پیشنهاد', 'رویداد کلیدی', 'analytics_stage_event_proposals', 'is_key_event']],
    ]);
});
