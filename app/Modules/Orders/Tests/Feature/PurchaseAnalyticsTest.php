<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Support\PurchaseAnalytics;

it('sends each line with the ordered name and brand and the product\'s categories now', function (): void {
    $category = Category::factory()->create([Category::COLUMN_NAME_FA => 'مکمل‌ها']);
    $product = Product::factory()->create([
        Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId(),
        Product::COLUMN_PRIMARY_SUBCATEGORY_ID => Subcategory::factory()->for($category)->create([Subcategory::COLUMN_NAME_FA => 'ویتامین‌ها'])->getId(),
    ]);
    $order = Order::factory()->paid()->create();
    (new OrderItem)->setOrderId($order->getId())->setProductId($product->getId())->setProductName('ویتامین D3')->setBrandName('ویتان')->setSku('SKU-1')
        ->setQuantity(2)->setListPrice(500_000)->setUnitPrice(500_000)->setPaidTotal(1_000_000)->setProductSnapshot([])->save();
    (new OrderItem)->setOrderId($order->getId())->setProductName('کالای حذف‌شده')->setSku('SKU-2')
        ->setQuantity(1)->setListPrice(200_000)->setUnitPrice(200_000)->setPaidTotal(200_000)->setProductSnapshot([])->save();

    $items = PurchaseAnalytics::params($order)['items'];

    expect($items)->toBe([
        ['item_id' => 'SKU-1', 'item_name' => 'ویتامین D3', 'item_brand' => 'ویتان', 'item_category' => 'مکمل‌ها', 'item_category2' => 'ویتامین‌ها', 'price' => 50_000, 'quantity' => 2],
        ['item_id' => 'SKU-2', 'item_name' => 'کالای حذف‌شده', 'price' => 20_000, 'quantity' => 1],
    ]);
});
