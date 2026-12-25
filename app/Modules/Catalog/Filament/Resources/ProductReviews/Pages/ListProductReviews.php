<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\ProductReviews\Pages;

use App\Modules\Catalog\Filament\Resources\ProductReviews\ProductReviewResource;
use Filament\Resources\Pages\ListRecords;

final class ListProductReviews extends ListRecords
{
    protected static string $resource = ProductReviewResource::class;
}
