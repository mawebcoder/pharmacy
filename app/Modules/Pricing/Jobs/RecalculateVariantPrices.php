<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Jobs;

use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Enums\PriceChangeReason;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Re-prices SKUs in the background on the «pricing» queue (roadmap D3.2, D9) from their latest price records, e.g.
 * after a product's haraj changes or nightly: SaveVariantPrices writes a new record only when something changed. The
 * pricing supervisor runs one process, so a SKU's records stay in order.
 */
final class RecalculateVariantPrices implements ShouldQueue
{
    use Queueable;

    public const string QUEUE = 'pricing';

    private const int CHUNK = 200;

    public int $tries = 3;

    /**
     * @param  list<int>  $variantIds
     */
    public function __construct(
        public readonly array $variantIds,
        public readonly PriceChangeReason $reason,
        public readonly ?int $adminId = null,
    ) {
        $this->onQueue(self::QUEUE);
    }

    public function handle(SaveVariantPrices $save): void
    {
        foreach (array_chunk(array_values(array_unique($this->variantIds)), self::CHUNK) as $variantIds) {
            $save(array_fill_keys($variantIds, null), $this->reason, $this->adminId);
        }
    }
}
