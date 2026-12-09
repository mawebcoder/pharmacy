<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages;

use App\Modules\Seo\Filament\Resources\MarketingSuggestions\MarketingSuggestionResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageMarketingSuggestions extends ManageRecords
{
    protected static string $resource = MarketingSuggestionResource::class;
}
