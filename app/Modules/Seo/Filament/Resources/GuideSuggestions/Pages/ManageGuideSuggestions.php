<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\GuideSuggestions\Pages;

use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Resources\GuideSuggestions\GuideSuggestionResource;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\MarketingGuide;
use Filament\Resources\Pages\ManageRecords;

final class ManageGuideSuggestions extends ManageRecords
{
    use HasPageGuide;

    protected static string $resource = GuideSuggestionResource::class;

    /**
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        return [...MarketingGuide::guideSuggestions(), ...MarketingDataSources::suggestions()];
    }

    protected function getHeaderActions(): array
    {
        return [$this->guideAction(), ...parent::getHeaderActions()];
    }
}
