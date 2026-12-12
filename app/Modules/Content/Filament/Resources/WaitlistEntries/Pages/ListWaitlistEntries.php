<?php

declare(strict_types=1);

namespace App\Modules\Content\Filament\Resources\WaitlistEntries\Pages;

use App\Modules\Content\Filament\Resources\WaitlistEntries\WaitlistEntryResource;
use Filament\Resources\Pages\ListRecords;

final class ListWaitlistEntries extends ListRecords
{
    protected static string $resource = WaitlistEntryResource::class;
}
