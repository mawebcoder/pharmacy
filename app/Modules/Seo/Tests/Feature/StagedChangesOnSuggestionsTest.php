<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ChangeMarketingSuggestionStatus;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\StagedChangeKind;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages\ManageMarketingSuggestions;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\MarketingGetSuggestion;
use App\Modules\Seo\Mcp\Tools\MarketingListSuggestions;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Models\SynonymProposal;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

/*
| Staged changes live in marketing_suggestions (owner, 2026-12-29): SEO fields, search synonyms, tags and product
| category moves show on «پیشنهادها» with the marketing ideas, an admin applies or rejects them there, and the
| marketing tools and their status bookkeeping keep to the ideas.
*/

beforeEach(fn () => Http::preventStrayRequests());

it('shows staged changes on «پیشنهادها», where an admin applies or rejects them', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $seo = SeoProposal::factory()->create();
    $synonym = SynonymProposal::factory()->create();
    $seoRow = MarketingSuggestion::query()->findOrFail($seo->getId());
    $synonymRow = MarketingSuggestion::query()->findOrFail($synonym->getId());

    expect($seoRow->getChangeKind())->toBe(StagedChangeKind::SeoField)
        ->and($seoRow->getStatus())->toBe(MarketingSuggestionStatus::Proposed)
        ->and($synonymRow->getAfterText())->toBe('سرم ↔ serum');

    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    livewire(ManageMarketingSuggestions::class)
        ->assertCanSeeTableRecords([$seoRow, $synonymRow])
        ->assertTableActionHidden('approved', $seoRow)
        ->callTableAction('apply', $seoRow)
        ->assertHasNoTableActionErrors()
        ->callTableAction('reject', $synonymRow, ['note' => 'لازم نیست.'])
        ->assertHasNoTableActionErrors();

    expect(Category::query()->findOrFail($seo->getEntityId())->getSeoTitle())->toBe($seo->getAfter())
        ->and($seo->fresh()->getStatus())->toBe(SeoProposalStatus::Applied)
        ->and($synonym->fresh()->getStatus())->toBe(SeoProposalStatus::Rejected)
        ->and($synonymRow->fresh()->getStatus())->toBe(MarketingSuggestionStatus::Dismissed);
});

it('keeps staged changes out of the marketing tools and their status bookkeeping', function (): void {
    $seo = SeoProposal::factory()->create();

    HutanaSeoServer::tool(MarketingListSuggestions::class, [])->assertOk()->assertDontSee('"suggestion_id":'.$seo->getId());
    HutanaSeoServer::tool(MarketingGetSuggestion::class, ['suggestion_id' => $seo->getId()])->assertSee('not_found');

    expect(fn () => app(ChangeMarketingSuggestionStatus::class)([$seo->getId()], MarketingSuggestionStatus::Dismissed, 'کنار بگذار.', 'agent:test'))
        ->toThrow(MarketingRecordRefused::class, 'staged change')
        ->and($seo->fresh()->isPending())->toBeTrue();
});
