<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The «راهنما» button of every page in the marketing panel («بازاریابی»; owner, 2026-12-10): a side panel that says what
 * the page is for, which server, Google API or tool its data comes from, each figure's technical name there, how to
 * use the data, how to read each part and the words it uses, in plain Persian.
 *
 * @phpstan-type PageGuide array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
 */
trait HasPageGuide
{
    /**
     * @return PageGuide
     */
    abstract protected function pageGuide(): array;

    protected function guideAction(): Action
    {
        $title = $this->getTitle();

        return Action::make('guide')
            ->label('راهنما')
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('gray')
            ->modalHeading('راهنمای «'.($title instanceof Htmlable ? strip_tags($title->toHtml()) : $title).'»')
            ->modalContent(fn () => view('seo::filament.marketing-guide', ['guide' => $this->pageGuide()]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('بستن')
            ->modalWidth(Width::TwoExtraLarge)
            ->slideOver();
    }
}
