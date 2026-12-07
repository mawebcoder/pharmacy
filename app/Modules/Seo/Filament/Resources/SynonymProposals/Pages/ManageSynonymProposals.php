<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\SynonymProposals\Pages;

use App\Modules\Seo\Filament\Resources\SynonymProposals\SynonymProposalResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageSynonymProposals extends ManageRecords
{
    protected static string $resource = SynonymProposalResource::class;
}
