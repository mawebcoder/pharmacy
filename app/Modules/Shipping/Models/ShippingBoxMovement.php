<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Database\Factories\ShippingBoxMovementFactory;
use App\Modules\Shipping\Enums\BoxMovementReason;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change to a box's stock («گردش کارتن», owner 2026-12-22): how many came in (+) or went out (−) and why, with the
 * purchase or order behind it and who made it. A box's stock is the sum of its rows. Rows are only ever added.
 */
final class ShippingBoxMovement extends Model
{
    /** @use HasFactory<ShippingBoxMovementFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_BOX_ID = 'box_id';

    public const string COLUMN_QUANTITY = 'quantity';

    public const string COLUMN_REASON = 'reason';

    public const string COLUMN_PURCHASE_ID = 'purchase_id';

    public const string COLUMN_ORDER_ID = 'order_id';

    public const string COLUMN_NOTE = 'note';

    public const string COLUMN_CREATED_BY = 'created_by';

    public const string COLUMN_CREATED_AT = 'created_at';

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getBoxId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_BOX_ID);
    }

    public function setBoxId(int $boxId): static
    {
        return $this->setAttribute(self::COLUMN_BOX_ID, $boxId);
    }

    public function getQuantity(): int
    {
        return (int) $this->getAttribute(self::COLUMN_QUANTITY);
    }

    public function setQuantity(int $quantity): static
    {
        return $this->setAttribute(self::COLUMN_QUANTITY, $quantity);
    }

    public function getReason(): BoxMovementReason
    {
        return $this->getAttribute(self::COLUMN_REASON);
    }

    public function setReason(BoxMovementReason $reason): static
    {
        return $this->setAttribute(self::COLUMN_REASON, $reason);
    }

    public function getPurchaseId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_PURCHASE_ID);

        return $value === null ? null : (int) $value;
    }

    public function setPurchaseId(?int $purchaseId): static
    {
        return $this->setAttribute(self::COLUMN_PURCHASE_ID, $purchaseId);
    }

    public function getOrderId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_ORDER_ID);

        return $value === null ? null : (int) $value;
    }

    public function setOrderId(?int $orderId): static
    {
        return $this->setAttribute(self::COLUMN_ORDER_ID, $orderId);
    }

    public function getNote(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_NOTE);

        return $value === null ? null : (string) $value;
    }

    public function setNote(?string $note): static
    {
        return $this->setAttribute(self::COLUMN_NOTE, $note);
    }

    public function setCreatedBy(?int $adminId): static
    {
        return $this->setAttribute(self::COLUMN_CREATED_BY, $adminId);
    }

    /**
     * @return BelongsTo<ShippingBox, $this>
     */
    public function box(): BelongsTo
    {
        return $this->belongsTo(ShippingBox::class, self::COLUMN_BOX_ID);
    }

    /**
     * @return BelongsTo<ShippingBoxPurchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(ShippingBoxPurchase::class, self::COLUMN_PURCHASE_ID);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, self::COLUMN_ORDER_ID);
    }

    /**
     * @return BelongsTo<AdminUser, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, self::COLUMN_CREATED_BY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_QUANTITY => 'integer',
            self::COLUMN_REASON => BoxMovementReason::class,
        ];
    }
}
