<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Widgets\MarketingDatasetChart;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Support\MarketingDatasets;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\MarketingGuide;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * The page of one marketing skill in the marketing panel («بازاریابی»): the skill's latest run (or the one chosen in
 * «اجراهای قبلی») as saved by marketing_save_analysis: its summary, sources and missing sources, stat cards, charts,
 * tables and findings. Every run of the skill saves a new analysis, so the page shows fresh data after each run.
 * Each page is its own Shield permission (View:MarketingSearchSeoStrategistPage, …).
 */
abstract class MarketingSkillPage extends Page
{
    use HasPageGuide;
    use HasPageShield;

    private const int RUNS_IN_MENU = 15;

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    #[Url]
    public ?int $analysis = null;

    abstract public static function skill(): MarketingSkill;

    public static function getNavigationLabel(): string
    {
        return static::skill()->label();
    }

    public static function getNavigationParentItem(): string
    {
        return static::skill()->navigationParent();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return static::skill()->icon();
    }

    public static function getNavigationSort(): ?int
    {
        return 20 + (int) array_search(static::skill(), MarketingSkill::cases(), true);
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return static::skill()->slug();
    }

    public function getTitle(): string
    {
        return static::skill()->label();
    }

    public function run(): ?MarketingAnalysis
    {
        return once(fn (): ?MarketingAnalysis => $this->analysis === null
            ? MarketingAnalysis::latestOf(static::skill())
            : MarketingAnalysis::query()->where(MarketingAnalysis::COLUMN_SKILL, static::skill())->find($this->analysis));
    }

    public function getSubheading(): ?string
    {
        $run = $this->run();

        if ($run === null) {
            return null;
        }

        $period = $run->getPeriodStart() !== null && $run->getPeriodEnd() !== null
            ? 'داده‌های '.JalaliDate::display($run->getPeriodStart()).' تا '.JalaliDate::display($run->getPeriodEnd()).'، '
            : '';

        return PersianDigits::toPersian($period.'اجرا در '.JalaliDate::display($run->getCreatedAt() ?? now(), 'j F Y، H:i'));
    }

    public function content(Schema $schema): Schema
    {
        $run = $this->run();
        $charts = $run === null ? [] : array_values(array_filter($run->getDatasets(), fn (array $dataset): bool => in_array($dataset['kind'], MarketingDatasets::CHART_KINDS, true)));

        return $schema->components([
            View::make('seo::filament.marketing-run')->viewData(fn (): array => ['run' => $run, 'skill' => static::skill()]),
            Grid::make(2)
                ->visible($charts !== [])
                ->schema(fn (): array => $this->getWidgetsSchemaComponents(array_map(
                    fn (array $dataset): mixed => MarketingDatasetChart::make(['analysisId' => $run?->getId(), 'datasetKey' => $dataset['key']]),
                    $charts,
                ))),
            View::make('seo::filament.marketing-tables')->visible($run !== null)->viewData(fn (): array => ['run' => $run]),
            View::make('seo::filament.marketing-run-findings')->visible($run !== null)->viewData(fn (): array => ['run' => $run]),
        ]);
    }

    /**
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        return [...MarketingGuide::skill(static::skill()), ...MarketingDataSources::skill(static::skill())];
    }

    /**
     * @return list<Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        $runs = MarketingAnalysis::query()->where(MarketingAnalysis::COLUMN_SKILL, static::skill())->latest(MarketingAnalysis::COLUMN_ID)->limit(self::RUNS_IN_MENU)->get();
        $shown = $this->run()?->getId();

        return [
            $this->guideAction(),
            ActionGroup::make($runs->map(fn (MarketingAnalysis $run): Action => Action::make('run'.$run->getId())
                ->label(PersianDigits::toPersian(JalaliDate::display($run->getCreatedAt() ?? now(), 'j F Y، H:i')).' — '.$run->getTitle())
                ->icon($run->getId() === $shown ? Heroicon::Check : null)
                ->url(static::getUrl(['analysis' => $run->getId()])))->all())
                ->label('اجراهای قبلی')
                ->icon(Heroicon::OutlinedClock)
                ->button()
                ->color('gray')
                ->visible($runs->count() > 1),
            Action::make('suggestions')
                ->label('پیشنهادهای این اجرا')
                ->icon(Heroicon::OutlinedLightBulb)
                ->color('gray')
                ->visible($shown !== null)
                ->url(url(MarketingFacts::SUGGESTIONS_PATH).'?'.http_build_query(['filters' => ['analysis' => ['value' => $shown]]])),
        ];
    }
}
