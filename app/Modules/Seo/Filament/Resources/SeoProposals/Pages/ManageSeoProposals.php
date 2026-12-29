<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\SeoProposals\Pages;

use App\Modules\Seo\Filament\Resources\SeoProposals\SeoProposalResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageSeoProposals extends ManageRecords
{
    protected static string $resource = SeoProposalResource::class;
}
