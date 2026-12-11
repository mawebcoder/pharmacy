<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages;

use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\MarketingSuggestionResource;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\MarketingGuide;
use Filament\Resources\Pages\ManageRecords;

final class ManageMarketingSuggestions extends ManageRecords
{
    use HasPageGuide;

    protected static string $resource = MarketingSuggestionResource::class;

    /**
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        return [...MarketingGuide::suggestions(), ...MarketingDataSources::suggestions()];
    }

    protected function getHeaderActions(): array
    {
        return [$this->guideAction(), ...parent::getHeaderActions()];
    }
}
