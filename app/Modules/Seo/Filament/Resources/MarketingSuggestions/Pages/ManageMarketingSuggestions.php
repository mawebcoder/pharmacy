<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages;

use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\MarketingSuggestionResource;
use App\Modules\Seo\Support\MarketingGuide;
use Filament\Resources\Pages\ManageRecords;

final class ManageMarketingSuggestions extends ManageRecords
{
    use HasPageGuide;

    protected static string $resource = MarketingSuggestionResource::class;

    /**
     * @return array{intro: string, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        return MarketingGuide::suggestions();
    }

    protected function getHeaderActions(): array
    {
        return [$this->guideAction(), ...parent::getHeaderActions()];
    }
}
