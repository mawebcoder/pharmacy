<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Actions\ChangeProductReviewStatus;
use App\Modules\Catalog\Actions\ReplyToProductReview;
use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Identity\Models\Customer;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Sample comments (owner, 2026-12-24) on the first active product, to see every case of «نظرات»: a buyer's comment
 * with «پاسخ هوتانا» and votes, a comment from a customer who did not buy, one from a customer without a name, and one
 * waiting for approval (admin only). Local and testing only; running it again replaces the demo comments.
 *
 *   php artisan db:seed --class=ProductReviewsDemoSeeder
 */
final class ProductReviewsDemoSeeder extends Seeder
{
    private const string MOBILE_PREFIX = '0990000';

    public function run(ChangeProductReviewStatus $changeStatus, ReplyToProductReview $reply): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ProductReviewsDemoSeeder adds sample comments and does not run in production.');
        }

        $product = Product::query()->active()->orderBy(Product::COLUMN_ID)->firstOrFail();
        $adminId = AdminUser::query()->value(AdminUser::COLUMN_ID);
        ProductReview::query()->whereIn(ProductReview::COLUMN_CUSTOMER_ID, Customer::query()->where(Customer::COLUMN_MOBILE, 'like', self::MOBILE_PREFIX.'%')->select(Customer::COLUMN_ID))->delete();

        $buyer = $this->customer('0001', 'علی', 'کریمی');
        $this->buy($buyer, $product);
        $visitor = $this->customer('0002', 'نرگس', 'صادقی');
        $nameless = $this->customer('0003', null, null);
        $waiting = $this->customer('0004', 'رضا', 'نوری');

        $comments = [
            [$buyer, '2026-10-24 09:30', ProductReviewStatus::Approved, "دو ماه است هر شب استفاده می‌کنم. بافتش سبک است و زود جذب می‌شود، پوستم را چرب نمی‌کند و صبح‌ها خشکی دور بینی‌ام کمتر شده.\nبویش هم ملایم است.", 12, 'ممنون از نظرتان. برای پوست‌های خشک می‌توانید صبح‌ها هم یک لایهٔ نازک بزنید و بعد ضدآفتاب استفاده کنید.'],
            [$visitor, '2026-11-15 18:10', ProductReviewStatus::Approved, 'برای پوست مختلط من کمی سنگین بود، ولی برای فصل سرما گزینهٔ خوبی است.', 3, null],
            [$nameless, '2026-12-20 11:00', ProductReviewStatus::Approved, 'بسته‌بندی‌اش تمیز بود و تاریخ انقضای طولانی داشت.', 0, null],
            [$waiting, '2026-12-24 08:00', ProductReviewStatus::Pending, 'هنوز چند روز است استفاده می‌کنم؛ بعداً نتیجه را می‌نویسم.', 0, null],
        ];

        foreach ($comments as [$customer, $at, $status, $body, $helpful, $answer]) {
            $review = (new ProductReview)->setProductId($product->getId())->setCustomerId($customer->getId())->setBody($body)->setStatus(ProductReviewStatus::Pending);
            $review->setCreatedAt(Carbon::parse($at, (string) config('app.display_timezone'))->utc());
            $review->save();
            $changeStatus($review, $status);
            ProductReview::query()->whereKey($review->getId())->update([ProductReview::COLUMN_HELPFUL_COUNT => $helpful]);

            if ($answer !== null && $adminId !== null) {
                $reply($review, $answer, (int) $adminId);
            }
        }
    }

    private function customer(string $suffix, ?string $firstName, ?string $lastName): Customer
    {
        $customer = Customer::query()->firstOrNew([Customer::COLUMN_MOBILE => self::MOBILE_PREFIX.$suffix]);
        $customer->setFirstName($firstName)->setLastName($lastName)->save();

        return $customer;
    }

    private function buy(Customer $customer, Product $product): void
    {
        $order = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $customer->getId(), Order::COLUMN_STATUS => OrderStatus::Delivered]);

        (new OrderItem)
            ->setOrderId($order->getId())
            ->setProductId($product->getId())
            ->setProductName($product->getNameFa())
            ->setSku('DEMO-'.$order->getId())
            ->setQuantity(1)
            ->setProductSnapshot([])
            ->setListPrice(1_000_000)
            ->setUnitPrice(1_000_000)
            ->setPaidUnit(1_000_000)
            ->setPaidTotal(1_000_000)
            ->save();
    }
}
