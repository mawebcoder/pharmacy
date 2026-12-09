<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\MarketingAnalyses\Pages;

use App\Modules\Seo\Filament\Resources\MarketingAnalyses\MarketingAnalysisResource;
use Filament\Resources\Pages\ListRecords;

final class ListMarketingAnalyses extends ListRecords
{
    protected static string $resource = MarketingAnalysisResource::class;
}
