<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\TagProposals\Pages;

use App\Modules\Seo\Filament\Resources\TagProposals\TagProposalResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageTagProposals extends ManageRecords
{
    protected static string $resource = TagProposalResource::class;
}
