<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\ProductVariantFactory;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Media\Concerns\InteractsWithImagePresets;
use App\Modules\Media\Contracts\HasImagePresets;
use App\Modules\Media\Contracts\StoredImage;
use App\Modules\Shared\Contracts\HasActivityLogLabel;
use App\Modules\Shared\Support\Toman;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * The sellable unit of a product (roadmap D3.1), e.g. "۷۵ میلی‌لیتر". Money in rial, weight in grams, sizes in mm.
 * It may have its own photo (S13), shown first on the product page while it is picked.
 */
final class ProductVariant extends Model implements HasActivityLogLabel, HasImagePresets
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    use InteractsWithImagePresets;
    use LogsActivity;
    use SoftDeletes;

    public const string IMAGE_PHOTO = 'photo';

    public const string COLUMN_ID = 'id';

    public const string COLUMN_PRODUCT_ID = 'product_id';

    public const string COLUMN_SKU = 'sku';

    public const string COLUMN_BARCODE = 'barcode';

    public const string COLUMN_TITLE_FA = 'title_fa';

    public const string COLUMN_SORT = 'sort';

    public const string COLUMN_OFFICIAL_PRICE = 'official_price';

    public const string COLUMN_PRICE = 'price';

    public const string COLUMN_SALE_PRICE = 'sale_price';

    public const string COLUMN_HARAJ_PERCENT = 'haraj_percent';

    public const string COLUMN_CURRENT_PRICE_ID = 'current_price_id';

    public const string COLUMN_FLASH_DEAL_PRICE = 'flash_deal_price';

    public const string COLUMN_FLASH_DEAL_ID = 'flash_deal_id';

    public const string COLUMN_IS_NEAR_EXPIRY = 'is_near_expiry';

    public const string COLUMN_EXPIRY_DATE = 'expiry_date';

    public const string COLUMN_STOCK_STATUS = 'stock_status';

    public const string COLUMN_WEIGHT_G = 'weight_g';

    public const string COLUMN_LENGTH_MM = 'length_mm';

    public const string COLUMN_WIDTH_MM = 'width_mm';

    public const string COLUMN_HEIGHT_MM = 'height_mm';

    public const string COLUMN_DIMENSIONS_VERIFIED = 'dimensions_verified';

    public const string COLUMN_SHIP_SEPARATELY = 'ship_separately';

    public const string COLUMN_REQUIRES_COLD_CHAIN = 'requires_cold_chain';

    public const string COLUMN_MAX_PER_ORDER = 'max_per_order';

    public const string COLUMN_IS_ACTIVE = 'is_active';

    /** «ناموجود (دستی)»: held out of stock by an admin whatever the suppliers have (owner, 2026-12-02). */
    public const string COLUMN_IS_HELD_OUT_OF_STOCK = 'is_held_out_of_stock';

    /** Units sold in paid orders over all time, counted nightly (owner, 2026-12-02). */
    public const string COLUMN_UNITS_SOLD = 'units_sold';

    public const string COLUMN_CREATED_AT = 'created_at';

    public const string COLUMN_UPDATED_AT = 'updated_at';

    public const string COLUMN_DELETED_AT = 'deleted_at';

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getProductId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_PRODUCT_ID);
    }

    public function setProductId(int $value): static
    {
        return $this->setAttribute(self::COLUMN_PRODUCT_ID, $value);
    }

    public function getSku(): string
    {
        return (string) $this->getAttribute(self::COLUMN_SKU);
    }

    public function setSku(string $value): static
    {
        return $this->setAttribute(self::COLUMN_SKU, $value);
    }

    public function getBarcode(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_BARCODE);

        return $value === null ? null : (string) $value;
    }

    public function setBarcode(?string $value): static
    {
        return $this->setAttribute(self::COLUMN_BARCODE, $value);
    }

    public function getTitleFa(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TITLE_FA);
    }

    public function setTitleFa(string $value): static
    {
        return $this->setAttribute(self::COLUMN_TITLE_FA, $value);
    }

    /**
     * Position in the admin's order of the product's variants; the next SKU after an out-of-stock default.
     */
    public function getSort(): int
    {
        return (int) $this->getAttribute(self::COLUMN_SORT);
    }

    public function setSort(int $value): static
    {
        return $this->setAttribute(self::COLUMN_SORT, $value);
    }

    /**
     * Consumer price printed on the box, in rial (legal cap for medicines).
     */
    public function getOfficialPrice(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_OFFICIAL_PRICE);

        return $value === null ? null : (int) $value;
    }

    public function setOfficialPrice(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_OFFICIAL_PRICE, $value);
    }

    /**
     * Our selling price in rial.
     */
    public function getPrice(): int
    {
        return (int) $this->getAttribute(self::COLUMN_PRICE);
    }

    public function setPrice(int $value): static
    {
        return $this->setAttribute(self::COLUMN_PRICE, $value);
    }

    /**
     * Discounted price in rial while a discount is active.
     */
    /**
     * The latest Pricing price record (roadmap D3.2, S16); price, official_price and sale_price copy it.
     */
    public function getCurrentPriceId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_CURRENT_PRICE_ID);

        return $value === null ? null : (int) $value;
    }

    public function setCurrentPriceId(?int $priceId): static
    {
        return $this->setAttribute(self::COLUMN_CURRENT_PRICE_ID, $priceId);
    }

    public function getSalePrice(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_SALE_PRICE);

        return $value === null ? null : (int) $value;
    }

    public function setSalePrice(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_SALE_PRICE, $value);
    }

    /**
     * The SKU's own haraj percentage (owner, 2026-11-17): overrides the product's; 0 means no haraj on this SKU; null
     * inherits the product's. The pricing engine turns it into sale_price.
     */
    public function getHarajPercent(): ?float
    {
        $value = $this->getAttribute(self::COLUMN_HARAJ_PERCENT);

        return $value === null ? null : (float) $value;
    }

    public function setHarajPercent(?float $value): static
    {
        return $this->setAttribute(self::COLUMN_HARAJ_PERCENT, $value);
    }

    /**
     * The live flash deal's price (S28), copied here by SyncFlashDealPrices while the deal runs and is not sold out.
     */
    public function getFlashDealPrice(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_FLASH_DEAL_PRICE);

        return $value === null ? null : (int) $value;
    }

    public function getFlashDealId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_FLASH_DEAL_ID);

        return $value === null ? null : (int) $value;
    }

    /**
     * «زودمصرف»: the stock of the supplier the site sells from now is near expiry (owner, 2026-11-17), written by the
     * pricing engine, or by a live flash deal's supplier.
     */
    public function isNearExpiry(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_NEAR_EXPIRY);
    }

    /**
     * That stock's expiry date, shown on the product page while «زودمصرف».
     */
    public function getExpiryDate(): ?CarbonImmutable
    {
        return $this->getAttribute(self::COLUMN_EXPIRY_DATE);
    }

    public function setNearExpiry(bool $isNearExpiry, ?CarbonInterface $expiryDate): static
    {
        return $this->setAttribute(self::COLUMN_IS_NEAR_EXPIRY, $isNearExpiry)
            ->setAttribute(self::COLUMN_EXPIRY_DATE, $isNearExpiry ? $expiryDate?->toDateString() : null);
    }

    /**
     * Puts a live flash deal's price on the SKU, or clears it (null).
     */
    public function setFlashDeal(?int $dealId, ?int $dealPrice): static
    {
        return $this->setAttribute(self::COLUMN_FLASH_DEAL_ID, $dealId)->setAttribute(self::COLUMN_FLASH_DEAL_PRICE, $dealId === null ? null : $dealPrice);
    }

    /**
     * Packaged weight in grams.
     */
    public function getWeightG(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_WEIGHT_G);

        return $value === null ? null : (int) $value;
    }

    public function setWeightG(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_WEIGHT_G, $value);
    }

    /**
     * Packaged length in millimetres.
     */
    public function getLengthMm(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_LENGTH_MM);

        return $value === null ? null : (int) $value;
    }

    public function setLengthMm(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_LENGTH_MM, $value);
    }

    public function getWidthMm(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_WIDTH_MM);

        return $value === null ? null : (int) $value;
    }

    public function setWidthMm(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_WIDTH_MM, $value);
    }

    public function getHeightMm(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_HEIGHT_MM);

        return $value === null ? null : (int) $value;
    }

    public function setHeightMm(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_HEIGHT_MM, $value);
    }

    public function areDimensionsVerified(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_DIMENSIONS_VERIFIED);
    }

    public function getDimensionsVerified(): bool
    {
        return $this->areDimensionsVerified();
    }

    public function setDimensionsVerified(bool $value): static
    {
        return $this->setAttribute(self::COLUMN_DIMENSIONS_VERIFIED, $value);
    }

    public function shipsSeparately(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_SHIP_SEPARATELY);
    }

    public function getShipSeparately(): bool
    {
        return $this->shipsSeparately();
    }

    public function setShipSeparately(bool $value): static
    {
        return $this->setAttribute(self::COLUMN_SHIP_SEPARATELY, $value);
    }

    public function requiresColdChain(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_REQUIRES_COLD_CHAIN);
    }

    public function getRequiresColdChain(): bool
    {
        return $this->requiresColdChain();
    }

    public function setRequiresColdChain(bool $value): static
    {
        return $this->setAttribute(self::COLUMN_REQUIRES_COLD_CHAIN, $value);
    }

    public function getMaxPerOrder(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_MAX_PER_ORDER);

        return $value === null ? null : (int) $value;
    }

    public function setMaxPerOrder(?int $value): static
    {
        return $this->setAttribute(self::COLUMN_MAX_PER_ORDER, $value);
    }

    public function isActive(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_ACTIVE);
    }

    public function getIsActive(): bool
    {
        return $this->isActive();
    }

    public function setIsActive(bool $value): static
    {
        return $this->setAttribute(self::COLUMN_IS_ACTIVE, $value);
    }

    public function getStockStatus(): StockStatus
    {
        return $this->getAttribute(self::COLUMN_STOCK_STATUS);
    }

    public function setStockStatus(StockStatus $status): static
    {
        return $this->setAttribute(self::COLUMN_STOCK_STATUS, $status);
    }

    /**
     * @return array<string, string>
     */
    public function imagePresets(): array
    {
        return [self::IMAGE_PHOTO => 'product'];
    }

    /**
     * The SKU's own photo, or null when it shows the product's gallery only.
     */
    public function getPhoto(): ?StoredImage
    {
        return $this->image(self::IMAGE_PHOTO);
    }

    /**
     * Whether the cart may take this SKU now (S21): active product of a type sold online, no prescription, no cold
     * chain, active and in stock. Needs the product loaded. The cart itself checks through PurchasableVariants.
     */
    public function canAddToCart(): bool
    {
        $product = $this->getProduct();

        return $product instanceof Product
            && $product->isActive()
            && $product->isSellableType()
            && ! $product->requiresPrescription()
            && $this->isActive()
            && ! $this->requiresColdChain()
            && $this->isInStock();
    }

    public function isHeldOutOfStock(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_HELD_OUT_OF_STOCK);
    }

    public function setHeldOutOfStock(bool $held): static
    {
        return $this->setAttribute(self::COLUMN_IS_HELD_OUT_OF_STOCK, $held);
    }

    public function getUnitsSold(): int
    {
        return (int) $this->getAttribute(self::COLUMN_UNITS_SOLD);
    }

    public function isInStock(): bool
    {
        return $this->getStockStatus() !== StockStatus::OutOfStock;
    }

    /**
     * The price the customer pays now, in rial: a live flash deal's price (S28), else the sale price when set, else the
     * price.
     */
    public function currentPrice(): int
    {
        return $this->getFlashDealPrice() ?? $this->regularPrice();
    }

    /**
     * The price without a flash deal: the sale price when set, else the price.
     */
    public function regularPrice(): int
    {
        return $this->getSalePrice() ?? $this->getPrice();
    }

    /**
     * The struck-through price, in rial: the box price when the customer pays less than it; without a box price,
     * the price before the sale. Null when there is nothing to strike through.
     */
    public function compareAtPrice(): ?int
    {
        $official = $this->getOfficialPrice();

        if ($official !== null && $official > $this->currentPrice()) {
            return $official;
        }

        if ($official === null && $this->getFlashDealPrice() !== null) {
            return $this->regularPrice();
        }

        return $official === null && $this->getSalePrice() !== null ? $this->getPrice() : null;
    }

    /**
     * Discount against the struck-through price, in whole percent.
     */
    public function discountPercent(): int
    {
        $compareAt = $this->compareAtPrice();

        return $compareAt === null ? 0 : Toman::discountPercent($compareAt, $this->currentPrice());
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    public function getUpdatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_UPDATED_AT);
    }

    public function getDeletedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_DELETED_AT);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function getProduct(): ?Product
    {
        return $this->getRelationValue('product');
    }

    /**
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(self::COLUMN_IS_ACTIVE, true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('catalog')
            ->logAll()
            ->logExcept([self::COLUMN_ID, self::COLUMN_CREATED_AT, self::COLUMN_UPDATED_AT])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function activityLogLabel(): string
    {
        return 'تنوع محصول: '.$this->getSku().' ('.$this->getTitleFa().')';
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_PRODUCT_ID => 'integer',
            self::COLUMN_OFFICIAL_PRICE => 'integer',
            self::COLUMN_PRICE => 'integer',
            self::COLUMN_SALE_PRICE => 'integer',
            self::COLUMN_HARAJ_PERCENT => 'decimal:2',
            self::COLUMN_FLASH_DEAL_PRICE => 'integer',
            self::COLUMN_FLASH_DEAL_ID => 'integer',
            self::COLUMN_IS_NEAR_EXPIRY => 'boolean',
            self::COLUMN_EXPIRY_DATE => 'immutable_date',
            self::COLUMN_CURRENT_PRICE_ID => 'integer',
            self::COLUMN_STOCK_STATUS => StockStatus::class,
            self::COLUMN_WEIGHT_G => 'integer',
            self::COLUMN_LENGTH_MM => 'integer',
            self::COLUMN_WIDTH_MM => 'integer',
            self::COLUMN_HEIGHT_MM => 'integer',
            self::COLUMN_DIMENSIONS_VERIFIED => 'boolean',
            self::COLUMN_SHIP_SEPARATELY => 'boolean',
            self::COLUMN_REQUIRES_COLD_CHAIN => 'boolean',
            self::COLUMN_MAX_PER_ORDER => 'integer',
            self::COLUMN_IS_ACTIVE => 'boolean',
            self::COLUMN_UNITS_SOLD => 'integer',
            self::COLUMN_IS_HELD_OUT_OF_STOCK => 'boolean',
            self::COLUMN_SORT => 'integer',
        ];
    }
}
