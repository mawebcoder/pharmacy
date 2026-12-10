<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\AnalyticsEventProposals\Pages;

use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Resources\AnalyticsEventProposals\AnalyticsEventProposalResource;
use App\Modules\Seo\Support\MarketingGuide;
use Filament\Resources\Pages\ManageRecords;

final class ManageAnalyticsEventProposals extends ManageRecords
{
    use HasPageGuide;

    protected static string $resource = AnalyticsEventProposalResource::class;

    /**
     * @return array{intro: string, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        return MarketingGuide::analyticsEvents();
    }

    protected function getHeaderActions(): array
    {
        return [$this->guideAction(), ...parent::getHeaderActions()];
    }
}
