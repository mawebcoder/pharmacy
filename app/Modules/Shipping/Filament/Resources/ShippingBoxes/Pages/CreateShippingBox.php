<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages;

use App\Modules\Shipping\Actions\SaveShippingBox;
use App\Modules\Shipping\Data\ShippingBoxData;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\ShippingBoxResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateShippingBox extends CreateRecord
{
    protected static string $resource = ShippingBoxResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(SaveShippingBox::class)(ShippingBoxData::fromArray($data));
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
