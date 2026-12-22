<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Listeners;

use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Shipping\Actions\SyncOrderBoxStock;

/**
 * A cancelled order's boxes that were not sent go back into stock (owner, 2026-12-22).
 */
final readonly class ReturnCancelledOrderBoxes
{
    public function __construct(
        private SyncOrderBoxStock $syncBoxStock,
    ) {}

    public function handle(OrderCancelled $event): void
    {
        ($this->syncBoxStock)($event->orderId);
    }
}
