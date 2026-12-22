<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages;

use App\Modules\Shipping\Filament\Resources\ShippingBoxes\ShippingBoxResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListShippingBoxes extends ListRecords
{
    protected static string $resource = ShippingBoxResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('افزودن کارتن')];
    }
}
