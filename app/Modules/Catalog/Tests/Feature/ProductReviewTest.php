<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\ReplyToProductReview;
use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Modules\Catalog\Filament\Resources\ProductReviews\Pages\ViewProductReview;
use App\Modules\Catalog\Filament\Resources\ProductReviews\ProductReviewResource;
use App\Modules\Catalog\Livewire\ProductReviews;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductReviewVote;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Identity\Models\Customer;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;

use function Pest\Livewire\livewire;

/*
| Product comments (owner, 2026-12-24): text and 1 to 5 stars (owner, 2026-12-26), shown once an admin approves them, answered only by an admin, with
| the full name, «خریدار این محصول», the date in words and «این نظر برایم مفید بود». Staff press «دیده شد», and the
| unseen comments are counted on the admin menu.
*/

beforeEach(function (): void {
    $this->product = Product::factory()->active()->create();
    $this->customer = Customer::factory()->named('مریم', 'احمدی')->create();
});

function boughtProduct(Customer $customer, Product $product, OrderStatus $status = OrderStatus::Delivered): void
{
    $order = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $customer->getId(), Order::COLUMN_STATUS => $status]);

    (new OrderItem)
        ->setOrderId($order->getId())
        ->setProductId($product->getId())
        ->setProductName($product->getNameFa())
        ->setSku('SKU-'.fake()->unique()->numerify('#####'))
        ->setQuantity(1)
        ->setProductSnapshot([])
        ->setListPrice(100_000)
        ->setUnitPrice(100_000)
        ->setPaidUnit(100_000)
        ->setPaidTotal(100_000)
        ->save();
}

it('saves a signed-in customer\'s comment as pending and unseen, and hides it until approved', function (): void {
    $this->actingAs($this->customer, 'customer');

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->set('rating', 5)
        ->set('body', 'بافت سبکی دارد و پوستم را چرب نکرد.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSee('مریم احمدی عزیز، از اینکه تجربه‌تان را با ما در میان گذاشتید ممنونیم.')
        ->assertSee('نظر شما به دیگران کمک می‌کند انتخاب بهتری داشته باشند.')
        ->assertDontSee('بافت سبکی دارد و پوستم را چرب نکرد.');

    expect(ProductReview::query()->sole())
        ->getStatus()->toBe(ProductReviewStatus::Pending)
        ->getRating()->toBe(5)
        ->getCustomerId()->toBe($this->customer->getId())
        ->isViewed()->toBeFalse();
});

it('keeps the comment as written: half-spaces, digits and Latin case, with Arabic ye and kaf made Persian', function (): void {
    $this->actingAs($this->customer, 'customer');

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->set('rating', 4)
        ->set('body', "بعد از ۲ هفته پوستم نرم\u{200C}تر شد؛ با ويتامين C هم می\u{200C}زنم.")
        ->call('submit')
        ->assertHasNoErrors();

    expect(ProductReview::query()->sole()->getBody())->toBe("بعد از ۲ هفته پوستم نرم\u{200C}تر شد؛ با ویتامین C هم می\u{200C}زنم.");
});

it('refuses a short comment and a second one while the first waits', function (): void {
    $this->actingAs($this->customer, 'customer');
    $component = livewire(ProductReviews::class, ['productId' => $this->product->getId()])->set('rating', 4);

    $component->set('body', 'خوب')->call('submit')->assertHasErrors(['body' => 'min']);

    ProductReview::factory()->for($this->product)->create([ProductReview::COLUMN_CUSTOMER_ID => $this->customer->getId()]);
    $component->set('body', 'یک نظر دیگر دربارهٔ همین کالا')->call('submit')->assertHasErrors('body');

    expect(ProductReview::query()->count())->toBe(1);
});

it('refuses a comment while another submit of the same customer and product still holds the lock', function (): void {
    Sleep::fake(syncWithCarbon: true);
    $held = Cache::lock('product-review:'.$this->customer->getId().':'.$this->product->getId(), 10);
    expect($held->get())->toBeTrue();
    $this->actingAs($this->customer, 'customer');

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->set('rating', 4)
        ->set('body', 'نظری که همزمان دو بار فرستاده شد.')
        ->call('submit')
        ->assertHasErrors('body');

    $held->release();
    expect(ProductReview::query()->count())->toBe(0);
});

it('sends a guest to sign in instead of saving a comment', function (): void {
    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->assertSee('ورود و نوشتن نظر')
        ->set('body', 'نظری که مهمان نوشته است.')
        ->call('submit')
        ->assertRedirect(route('login'));

    expect(ProductReview::query()->count())->toBe(0);
});

it('shows approved comments with the full name, the date in words, the buyer badge only for paid orders, and the admin\'s answer', function (): void {
    $buyer = Customer::factory()->named('علی', 'کریمی')->create();
    $unpaid = Customer::factory()->named('نرگس', 'صادقی')->create();
    $cancelled = Customer::factory()->named('رضا', 'نوری')->create();
    boughtProduct($buyer, $this->product);
    Order::factory()->create([Order::COLUMN_CUSTOMER_ID => $unpaid->getId()]);
    boughtProduct($cancelled, $this->product, OrderStatus::Cancelled);

    $this->travelTo(Carbon::parse('2026-10-24 08:00', 'UTC')); // دوم آبان ۱۴۰۵
    ProductReview::factory()->for($this->product)->approved()->replied('ممنون؛ روزی دو بار استفاده کنید.')->create([ProductReview::COLUMN_CUSTOMER_ID => $buyer->getId(), ProductReview::COLUMN_BODY => 'نظر خریدار']);
    $this->travelBack();
    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_CUSTOMER_ID => $unpaid->getId(), ProductReview::COLUMN_BODY => 'نظر بدون خرید']);
    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_CUSTOMER_ID => $cancelled->getId(), ProductReview::COLUMN_BODY => 'نظر سفارش لغوشده']);
    ProductReview::factory()->for($this->product)->create([ProductReview::COLUMN_BODY => 'نظر در انتظار']);
    ProductReview::factory()->for($this->product)->rejected()->create([ProductReview::COLUMN_BODY => 'نظر ردشده']);

    $html = livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->call('openAll')
        ->assertSee(['علی کریمی', 'نرگس صادقی', 'دوم آبان ۱۴۰۵', 'پاسخ هوتانا', 'ممنون؛ روزی دو بار استفاده کنید.', '۳ نظر'])
        ->assertDontSee(['نظر در انتظار', 'نظر ردشده'])
        ->html();

    expect(substr_count($html, 'خریدار این محصول'))->toBe(1);
    $this->get(route('products.show', $this->product))->assertOk()->assertSee(['نظرات کاربران', 'مشاهده ۳ نظر'])->assertDontSee('نظرات (۳)');
});

it('slides the 5 newest comments under the tabs and opens all of them, 10 at a time, with «مشاهده همه»', function (): void {
    foreach (range(1, 12) as $day) {
        $this->travelTo(Carbon::parse('2026-11-01 08:00', 'UTC')->addDays($day));
        ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_BODY => "نظر شمارهٔ {$day} دربارهٔ این کالا"]);
    }
    $this->travelBack();

    $component = livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->assertSee(['نظر شمارهٔ 12 دربارهٔ', 'نظر شمارهٔ 8 دربارهٔ', 'مشاهده همه', 'مشاهده ۱۲ نظر'])
        ->assertDontSee('نظر شمارهٔ 7 دربارهٔ');

    $component->call('openAll')->assertSet('showAll', true)->assertSee('نظر شمارهٔ 3 دربارهٔ')->assertDontSee('نظر شمارهٔ 2 دربارهٔ');
    $component->call('showMore')->assertSee('نظر شمارهٔ 1 دربارهٔ');
});

it('never shows the mobile of a customer without a name', function (): void {
    $nameless = Customer::factory()->create([Customer::COLUMN_MOBILE => '09127654321']);
    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_CUSTOMER_ID => $nameless->getId()]);

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->assertSee('کاربر هوتانا')
        ->assertDontSee(['09127654321', '۰۹۱۲۷۶۵۴۳۲۱']);
});

it('takes one «مفید بود» vote per customer, which a second press takes back, and none on their own comment', function (): void {
    $review = ProductReview::factory()->for($this->product)->approved()->create();
    $this->actingAs($this->customer, 'customer');
    $component = livewire(ProductReviews::class, ['productId' => $this->product->getId()])->call('openAll');

    $component->call('toggleHelpful', $review->getId())->assertSee('(۱)')->assertReturned(['voted' => true, 'count' => 1]);
    expect($review->fresh()->getHelpfulCount())->toBe(1)->and(ProductReviewVote::query()->count())->toBe(1);

    $component->call('toggleHelpful', $review->getId())->assertReturned(['voted' => false, 'count' => 0]);
    expect($review->fresh()->getHelpfulCount())->toBe(0)->and(ProductReviewVote::query()->count())->toBe(0);

    $own = ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_CUSTOMER_ID => $this->customer->getId()]);
    $component->call('toggleHelpful', $own->getId());
    expect($own->fresh()->getHelpfulCount())->toBe(0);

    $pending = ProductReview::factory()->for($this->product)->create();
    $component->call('toggleHelpful', $pending->getId());
    expect($pending->fresh()->getHelpfulCount())->toBe(0);
});

it('gives customers no way to answer a comment', function (): void {
    ProductReview::factory()->for($this->product)->approved()->create();
    $this->actingAs($this->customer, 'customer');

    expect(method_exists(ProductReviews::class, 'reply'))->toBeFalse();
    livewire(ProductReviews::class, ['productId' => $this->product->getId()])->assertDontSee('پاسخ دادن');
});

it('lists the customer\'s own comments with their status and answer in «نظرات من»', function (): void {
    ProductReview::factory()->for($this->product)->create([ProductReview::COLUMN_CUSTOMER_ID => $this->customer->getId(), ProductReview::COLUMN_BODY => 'نظر منتظر من']);
    ProductReview::factory()->for($this->product)->approved()->replied('پاسخ به نظر من')->create([ProductReview::COLUMN_CUSTOMER_ID => $this->customer->getId()]);
    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_BODY => 'نظر مشتری دیگر']);

    $this->actingAs($this->customer, 'customer')
        ->get(route('account.reviews'))
        ->assertOk()
        ->assertSee(['نظر منتظر من', 'در انتظار تأیید', 'تأییدشده', 'پاسخ به نظر من'])
        ->assertDontSee('نظر مشتری دیگر');
});

describe('admin', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
        $this->actingAs($this->admin, 'admin');
    });

    it('counts unseen comments on the menu until «دیده شد» is pressed; opening one does not mark it seen', function (): void {
        $review = ProductReview::factory()->for($this->product)->create();
        ProductReview::factory()->for($this->product)->approved()->create();
        ProductReview::factory()->for($this->product)->viewed()->create();

        expect(ProductReviewResource::getNavigationBadge())->toBe('۲');

        livewire(ViewProductReview::class, ['record' => $review->getId()])->assertSee($review->getBody());
        expect($review->fresh()->isViewed())->toBeFalse();

        livewire(ListProductReviews::class)->callTableAction('markViewed', $review);

        expect($review->fresh())
            ->isViewed()->toBeTrue()
            ->getViewedByAdminId()->toBe($this->admin->getId())
            ->and(ProductReviewResource::getNavigationBadge())->toBe('۱');
    });

    it('approves, rejects and answers a comment', function (): void {
        $review = ProductReview::factory()->for($this->product)->create();

        livewire(ViewProductReview::class, ['record' => $review->getId()])
            ->callAction('approve')
            ->callAction('reply', data: [ProductReview::COLUMN_ADMIN_REPLY => 'ممنون از نظرتان.']);

        expect($review->fresh())
            ->getStatus()->toBe(ProductReviewStatus::Approved)
            ->getAdminReply()->toBe('ممنون از نظرتان.')
            ->getRepliedByAdminId()->toBe($this->admin->getId());

        livewire(ViewProductReview::class, ['record' => $review->getId()])->callAction('reject');
        expect($review->fresh()->getStatus())->toBe(ProductReviewStatus::Rejected);

        app(ReplyToProductReview::class)($review->fresh(), '  ', $this->admin->getId());
        expect($review->fresh()->getAdminReply())->toBeNull();
    });

    it('keeps the comments from an admin without a role', function (): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->create(), 'admin')
            ->get(ProductReviewResource::getUrl('index'))
            ->assertForbidden();
    });
});

it('refuses a comment without stars or with stars outside 1 to 5', function (int $rating): void {
    $this->actingAs($this->customer, 'customer');

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->set('rating', $rating)
        ->set('body', 'بافت سبکی دارد و پوستم را چرب نکرد.')
        ->call('submit')
        ->assertHasErrors('rating')
        ->assertSee('به این کالا از ۱ تا ۵ ستاره امتیاز دهید.');

    expect(ProductReview::query()->count())->toBe(0);
})->with([0, 6]);

it('rates the product from its approved comments\' stars, recounted when an admin approves or rejects one', function (): void {
    $this->seed(RolesSeeder::class);
    $admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
    Filament::setCurrentPanel('admin');
    $this->actingAs($admin, 'admin');

    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_RATING => 5]);
    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_RATING => null]);
    $pending = ProductReview::factory()->for($this->product)->create([ProductReview::COLUMN_RATING => 2]);

    livewire(ViewProductReview::class, ['record' => $pending->getId()])->callAction('approve');
    expect($this->product->fresh())->getRatingAverage()->toBe(3.5)->getRatingCount()->toBe(2);

    livewire(ViewProductReview::class, ['record' => $pending->getId()])->callAction('reject');
    expect($this->product->fresh())->getRatingAverage()->toBe(5.0)->getRatingCount()->toBe(1);
});

it('shows the product\'s rating above the comments and each comment\'s stars', function (): void {
    ProductReview::factory()->for($this->product)->approved()->create([ProductReview::COLUMN_RATING => 4, ProductReview::COLUMN_BODY => 'نظر چهار ستاره']);
    $this->product->setRating(4.0, 1)->save();

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->assertSeeInOrder(['۴٫۰', 'امتیاز ۴٫۰ از ۵', 'از ۱ امتیاز، ۱ نظر', 'امتیاز ۴٫۰ از ۵', 'نظر چهار ستاره']);
});

it('thanks a customer without a name as «کاربر عزیز»', function (): void {
    $this->actingAs(Customer::factory()->create(), 'customer');

    livewire(ProductReviews::class, ['productId' => $this->product->getId()])
        ->set('rating', 4)
        ->set('body', 'بافت سبکی دارد و پوستم را چرب نکرد.')
        ->call('submit')
        ->assertSee('کاربر عزیز، از اینکه تجربه‌تان را با ما در میان گذاشتید ممنونیم.');
});
