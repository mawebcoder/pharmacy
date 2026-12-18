<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Filament\Imports;

use App\Modules\Catalog\Queries\VariantLookup;
use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Data\PriceInput;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Exceptions\PriceRefused;
use App\Modules\Pricing\Jobs\RecalculateVariantPrices;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Shared\Support\PersianDigits;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Throwable;

/**
 * Price import from a CSV (owner, 2026-12-18), Filament's import action on «ورود قیمت»: one SKU per row with its
 * product name (for reading only), box price and selling price in toman. Rows are applied in the background in chunks
 * of 50 on the «pricing» queue (one process, so a SKU's price records stay in order), each through SaveVariantPrices
 * as a new price record. The columns' format is checked first; whatever needs the database (the SKU exists, the
 * pricing rules) is checked while the row is saved. A row whose SKU is not in the shop is skipped silently (owner,
 * 2026-12-18): no failure, no mention in the notification. Any other row that fails never stops the others: it is
 * kept with its reason for the failed-rows CSV, and the admin's database notification at the end gives the counts.
 *
 * resolveRecord() returns an unsaved price record only to satisfy Filament; nothing is written through it.
 */
final class PriceImporter extends Importer
{
    public const int CHUNK_SIZE = 50;

    protected static ?string $model = VariantPrice::class;

    public static function getColumns(): array
    {
        $toman = fn (string $name, string $label): ImportColumn => ImportColumn::make($name)->label($label)->guess([$label])->exampleHeader($label)
            ->castStateUsing(fn (mixed $state): ?string => self::number($state));

        return [
            ImportColumn::make('sku')
                ->label('کد SKU')
                ->guess(['کد SKU', 'sku'])->exampleHeader('کد SKU')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): string => trim(PersianDigits::toLatin((string) $state)))
                ->rules(['required', 'string', 'max:64'])
                ->example('EV-D3-30'),
            ImportColumn::make('product_name')
                ->label('نام محصول')
                ->guess(['نام محصول'])->exampleHeader('نام محصول')
                ->helperText('فقط برای راهنما؛ خوانده نمی‌شود.')
                ->rules(['nullable', 'string', 'max:500'])
                ->example('ویتامین D3 ۱۰۰۰ · ۳۰ عددی'),
            $toman('official_price', 'قیمت روی جعبه (تومان)')
                ->requiredMapping()
                ->rules(['required', 'integer', 'min:1', 'max:1000000000'])
                ->example('485000'),
            $toman('price', 'قیمت فروش (تومان)')
                ->helperText('خالی: درصد تخفیف فعلی SKU روی قیمت جدید جعبه می‌ماند.')
                ->rules(['nullable', 'integer', 'min:1', 'lte:official_price'])
                ->example('450000'),
        ];
    }

    public function resolveRecord(): VariantPrice
    {
        return new VariantPrice;
    }

    /**
     * Prices are saved through SaveVariantPrices in saveRecord(), not copied onto a record.
     */
    public function fillRecord(): void {}

    /**
     * Finds the SKU and saves its new price record. A SKU not in the shop is skipped silently; a broken pricing rule
     * or a database error fails this row only.
     *
     * @throws RowImportFailedException
     */
    public function saveRecord(): void
    {
        $sku = (string) $this->data['sku'];
        $variantId = app(VariantLookup::class)->idsBySku([$sku])[mb_strtoupper($sku)] ?? null;

        if ($variantId === null) {
            return;
        }

        $sellingPrice = filled($this->data['price'] ?? null) ? (int) $this->data['price'] * 10 : null;
        $input = new PriceInput((int) $this->data['official_price'] * 10, sellingPrice: $sellingPrice);

        try {
            app(SaveVariantPrices::class)([$variantId => $input], PriceChangeReason::Import, $this->adminId());
        } catch (PriceRefused $refused) {
            throw new RowImportFailedException($refused->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            throw new RowImportFailedException('قیمت این ردیف ذخیره نشد (خطای پایگاه داده). دوباره امتحان کنید یا به پشتیبانی فنی خبر دهید.');
        }
    }

    public function getJobQueue(): string
    {
        return RecalculateVariantPrices::QUEUE;
    }

    public static function getCompletedNotificationTitle(Import $import): string
    {
        return 'ورود قیمت تمام شد';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = PersianDigits::toPersian((string) $import->successful_rows).' ردیف از '.PersianDigits::toPersian((string) $import->total_rows).' ردیف فایل «'.$import->file_name.'» بدون خطا پردازش شد.';
        $failed = $import->getFailedRowsCount();

        if ($failed > 0) {
            $body .= ' '.PersianDigits::toPersian((string) $failed).' ردیف اعمال نشد؛ فایل ردیف‌های ناموفق را با دلیل هر کدام دانلود کنید.';
        }

        return $body;
    }

    /**
     * A toman amount as written in the file ("485000", "485,000", "۴۸۵٬۰۰۰") → digits only; anything else is left as
     * it is for the integer rule to refuse. Blank → null.
     */
    public static function number(mixed $state): ?string
    {
        if (blank($state)) {
            return null;
        }

        $value = str_replace([',', '٬', '،', ' '], '', PersianDigits::toLatin(trim((string) $state)));

        return preg_match('/^\d+(\.0+)?$/', $value) === 1 ? (string) (int) $value : $value;
    }

    private function adminId(): ?int
    {
        $adminId = $this->getImport()->getAttribute('user_id');

        return $adminId === null ? null : (int) $adminId;
    }
}
