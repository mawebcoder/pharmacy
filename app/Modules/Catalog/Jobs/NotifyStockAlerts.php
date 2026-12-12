<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Jobs;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\StockAlert;
use App\Modules\Identity\Actions\NotifyCustomer;
use App\Modules\Identity\Queries\CustomerContact;
use App\Modules\Notifications\Data\SmsMessageData;
use App\Modules\Notifications\Enums\SmsTemplate;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Notifications\Messages\CustomerMessage;
use App\Modules\Settings\Queries\StoreSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * «خبرم کن» (owner, 2026-12-02): tells the customers waiting for a product, while «پیامک «خبرم کن»» is on in the store
 * settings, in their «اعلان‌ها», linked to the product. Back in stock is also texted and ends each wait; a discount is
 * advertising, which the site never texts (owner, 2026-12-12), so it is only in «اعلان‌ها», once per wait (the customer
 * keeps waiting for stock when the product is still out). With the switch off the waits are kept, so turning it on later
 * still reaches them.
 */
final class NotifyStockAlerts implements ShouldQueue
{
    use Queueable;

    /**
     * The kind of the «اعلان‌ها» message for a discount (it has no SMS template).
     */
    public const string DISCOUNT_NOTICE = 'stock_discount';

    public function __construct(
        public int $productId,
        public bool $backInStock,
        public int $discountPercent = 0,
    ) {}

    public function handle(StoreSettings $settings, CustomerContact $contacts, NotifyCustomer $notify): void
    {
        $product = Product::query()->active()->with('variants')->find($this->productId);

        if (! $settings->sendsStockAlertSms() || ! $product instanceof Product) {
            return;
        }

        if ($this->backInStock && ! ($product->getDefaultVariant()?->isInStock() ?? false)) {
            return;
        }

        // A few hundred waits at a time, their contacts in one query, never one query per customer.
        StockAlert::query()
            ->where(StockAlert::COLUMN_PRODUCT_ID, $product->getId())
            ->when(! $this->backInStock, fn ($query) => $query->whereNull(StockAlert::COLUMN_DISCOUNT_NOTIFIED_AT))
            ->chunkById(200, function ($alerts) use ($contacts, $notify, $product): void {
                $customerIds = array_values($alerts->map(fn (StockAlert $alert): int => $alert->getCustomerId())->all());
                $contactOf = $contacts->forMany($customerIds);
                $notifications = [];

                foreach ($customerIds as $customerId) {
                    $contact = $contactOf[$customerId] ?? null;

                    if ($contact === null) {
                        continue;
                    }

                    $name = $contact['name'] ?? 'مشتری';
                    $url = route('products.show', $product);

                    if (! $this->backInStock) {
                        $notifications[$customerId] = new CustomerMessage(self::DISCOUNT_NOTICE, 'کالا تخفیف خورد', "{$name} عزیز، «{$product->getNameFa()}» که منتظرش هستید {$this->discountPercent}٪ تخفیف خورد.", $url);

                        continue;
                    }

                    $message = new SmsMessageData($contact['mobile'], SmsTemplate::StockBackInStock, [$name, $product->getNameFa()]);
                    SendSmsJob::dispatch($message);
                    $content = $message->template->customerMessage($message->args);

                    if ($content !== null) {
                        $notifications[$customerId] = new CustomerMessage($message->template->value, $content['title'], $content['body'], $url);
                    }
                }

                $notify->many($notifications);

                $ids = $alerts->map(fn (StockAlert $alert): int => $alert->getId())->all();
                $this->backInStock
                    ? StockAlert::query()->whereKey($ids)->delete()
                    : StockAlert::query()->whereKey($ids)->update([StockAlert::COLUMN_DISCOUNT_NOTIFIED_AT => now()]);
            });
    }
}
