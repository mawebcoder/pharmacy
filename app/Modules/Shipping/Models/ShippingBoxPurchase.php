<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Shipping\Database\Factories\ShippingBoxPurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A box purchase («خرید کارتن», owner 2026-12-22): how many of a box we bought at what unit price (rial), from whom and
 * when. Written only by RecordShippingBoxPurchase and never edited or deleted; a mistake is fixed with a count.
 */
final class ShippingBoxPurchase extends Model
{
    /** @use HasFactory<ShippingBoxPurchaseFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_BOX_ID = 'box_id';

    public const string COLUMN_QUANTITY = 'quantity';

    public const string COLUMN_UNIT_PRICE = 'unit_price';

    public const string COLUMN_SUPPLIER = 'supplier';

    public const string COLUMN_PURCHASED_ON = 'purchased_on';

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

    public function getUnitPrice(): int
    {
        return (int) $this->getAttribute(self::COLUMN_UNIT_PRICE);
    }

    public function setUnitPrice(int $rial): static
    {
        return $this->setAttribute(self::COLUMN_UNIT_PRICE, $rial);
    }

    public function getSupplier(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_SUPPLIER);

        return $value === null ? null : (string) $value;
    }

    public function setSupplier(?string $supplier): static
    {
        return $this->setAttribute(self::COLUMN_SUPPLIER, $supplier);
    }

    public function getPurchasedOn(): Carbon
    {
        return $this->getAttribute(self::COLUMN_PURCHASED_ON);
    }

    public function setPurchasedOn(Carbon $date): static
    {
        return $this->setAttribute(self::COLUMN_PURCHASED_ON, $date);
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
            self::COLUMN_UNIT_PRICE => 'integer',
            self::COLUMN_PURCHASED_ON => 'date',
        ];
    }
}
