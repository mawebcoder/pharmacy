<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\CollectionProposals\Pages;

use App\Modules\Seo\Filament\Resources\CollectionProposals\CollectionProposalResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageCollectionProposals extends ManageRecords
{
    protected static string $resource = CollectionProposalResource::class;
}
