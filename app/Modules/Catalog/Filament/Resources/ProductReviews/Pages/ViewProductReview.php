<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\ProductReviews\Pages;

use App\Modules\Catalog\Filament\Resources\ProductReviews\ProductReviewResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * One comment with «دیده شد», «تأیید», «رد» and «پاسخ» on top. Opening it does not mark it seen: only «دیده شد» does
 * (owner, 2026-12-24).
 */
final class ViewProductReview extends ViewRecord
{
    protected static string $resource = ProductReviewResource::class;

    protected function getHeaderActions(): array
    {
        return ProductReviewResource::moderationActions();
    }
}
