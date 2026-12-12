<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\ProductCategoryMoves\Pages;

use App\Modules\Seo\Filament\Resources\ProductCategoryMoves\ProductCategoryMoveResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageProductCategoryMoves extends ManageRecords
{
    protected static string $resource = ProductCategoryMoveResource::class;
}
