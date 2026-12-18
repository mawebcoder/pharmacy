<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Queries;

use App\Modules\Pricing\Models\Provider;

/**
 * Suppliers for other modules' admin forms (roadmap S25): the purchase document picks one per row and the admin types
 * what was paid (owner, 2026-12-17: SKUs are not assigned to suppliers).
 */
final readonly class SupplierOptions
{
    /**
     * Active suppliers, by name.
     *
     * @return array<int, string> id => name
     */
    public function names(): array
    {
        /** @var array<int, string> */
        return Provider::query()
            ->where(Provider::COLUMN_IS_ACTIVE, true)
            ->orderBy(Provider::COLUMN_NAME)
            ->pluck(Provider::COLUMN_NAME, Provider::COLUMN_ID)
            ->all();
    }

    /**
     * The name of a supplier, active or not; null when there is none.
     */
    public function name(int $providerId): ?string
    {
        $name = Provider::query()->whereKey($providerId)->value(Provider::COLUMN_NAME);

        return $name === null ? null : (string) $name;
    }
}
