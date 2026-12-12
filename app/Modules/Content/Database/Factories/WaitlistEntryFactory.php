<?php

declare(strict_types=1);

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Enums\WaitlistSource;
use App\Modules\Content\Models\WaitlistEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Someone who joined from the cart and has not been sent the launch SMS. State: notified().
 *
 * @extends Factory<WaitlistEntry>
 */
final class WaitlistEntryFactory extends Factory
{
    protected $model = WaitlistEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            WaitlistEntry::COLUMN_NAME => 'مریم احمدی',
            WaitlistEntry::COLUMN_MOBILE => '0912'.fake()->unique()->numerify('#######'),
            WaitlistEntry::COLUMN_SOURCE => WaitlistSource::Cart,
        ];
    }

    public function notified(): static
    {
        return $this->state(fn (array $attributes): array => [WaitlistEntry::COLUMN_NOTIFIED_AT => now()]);
    }
}
