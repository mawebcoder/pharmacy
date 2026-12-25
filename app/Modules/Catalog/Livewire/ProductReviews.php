<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Livewire;

use App\Modules\Catalog\Actions\SubmitProductReview;
use App\Modules\Catalog\Actions\ToggleReviewHelpful;
use App\Modules\Catalog\Data\ProductReviewData;
use App\Modules\Catalog\Exceptions\ProductReviewRefused;
use App\Modules\Catalog\Http\Requests\StoreProductReviewRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Queries\ProductReviews as ProductReviewsQuery;
use App\Modules\Identity\Queries\CustomerPublicNames;
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * «نظرات کاربران» on the product page (owner, 2026-12-24): each approved comment shows the customer's full name,
 * «خریدار این محصول» when they bought it, the date in words («دوم آبان ۱۴۰۵»), «این نظر برایم مفید بود» with its count,
 * and the admin's answer («پاسخ هوتانا»). Customers cannot answer each other. Its own section under the tabs (owner,
 * 2026-12-25), the same on phones and desktops: a slider of the 5 newest comments, and «مشاهده همه» opens a modal with all
 * of them, 10 at a time, and the form. A signed-in customer writes a comment that waits for approval; a guest is sent
 * to sign in and comes back to the form. Every new comment carries 1 to 5 stars (owner, 2026-12-26): each card shows its
 * stars, and the heading shows the product's average and how many rated it. After sending, the customer is thanked by
 * name, told how the comment helps others choose, and that it shows after a short check (owner, 2026-12-26).
 */
final class ProductReviews extends Component
{
    use Interactions;
    use ThrottlesForms;

    public const int PER_PAGE = 10;

    public const int SLIDER_COUNT = 5;

    #[Locked]
    public int $productId;

    public string $body = '';

    /**
     * The stars picked in the form, 0 until one is picked.
     */
    public int $rating = 0;

    public int $limit = self::PER_PAGE;

    public bool $sent = false;

    /**
     * Whether the modal with every comment and the form is open.
     */
    public bool $showAll = false;

    public function openAll(): void
    {
        $this->limit = self::PER_PAGE;
        $this->showAll = true;
    }

    /**
     * Picking stars clears the «امتیاز دهید» error from an earlier submit.
     */
    public function updatedRating(): void
    {
        $this->resetValidation(ProductReview::COLUMN_RATING);
    }

    public function submit(SubmitProductReview $submitReview): void
    {
        $customerId = $this->customerId();

        if ($customerId === null) {
            $this->signIn();

            return;
        }

        if (! $this->passesFormThrottle('product-review', 'body')) {
            return;
        }

        $validated = $this->validate(StoreProductReviewRequest::baseRules(), StoreProductReviewRequest::fieldMessages(), StoreProductReviewRequest::fieldLabels());

        try {
            $_ = $submitReview(ProductReviewData::fromArray($validated, $this->productId, $customerId));
        } catch (ProductReviewRefused $refused) {
            $this->addError(ProductReview::COLUMN_BODY, $refused->getMessage());

            return;
        }

        $this->body = '';
        $this->rating = 0;
        $this->sent = true;
    }

    /**
     * Returns the viewer's vote and the new count for the slider's cards, which keep them in Alpine (Swiper's slides are
     * not re-rendered), or null when nothing changed.
     *
     * @return array{voted: bool, count: int}|null
     */
    public function toggleHelpful(int $reviewId, ToggleReviewHelpful $toggleHelpful): ?array
    {
        $customerId = $this->customerId();

        if ($customerId === null) {
            $this->toast()
                ->question('برای رأی دادن وارد حساب شوید', 'می‌خواهید وارد شوید تا بگویید این نظر برایتان مفید بود؟')
                ->confirm('بله، ورود', 'signIn')
                ->cancel('نه')
                ->send();

            return null;
        }

        try {
            $voted = $toggleHelpful($customerId, $reviewId);
        } catch (ProductReviewRefused $refused) {
            $this->toast()->warning($refused->getMessage())->send();

            return null;
        }

        return ['voted' => $voted, 'count' => (int) ProductReview::query()->whereKey($reviewId)->value(ProductReview::COLUMN_HELPFUL_COUNT)];
    }

    public function showMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    /**
     * Sends a guest to sign in and back to this product afterwards.
     */
    public function signIn(): void
    {
        if ($this->customerId() !== null) {
            return;
        }

        $slug = Product::query()->whereKey($this->productId)->value(Product::COLUMN_SLUG);
        session()->put('url.intended', $slug === null ? url()->previous() : route('products.show', $slug).'#reviews');
        $this->redirectRoute('login', navigate: true);
    }

    /**
     * «مریم احمدی» for the thank-you, or «کاربر» for a customer without a name; «عزیز» follows either.
     */
    private function thanksName(?string $publicName): string
    {
        return $publicName === null || $publicName === CustomerPublicNames::NAMELESS ? 'کاربر' : $publicName;
    }

    private function customerId(): ?int
    {
        $id = auth('customer')->user()?->getAuthIdentifier();

        return $id === null ? null : (int) $id;
    }

    public function render(ProductReviewsQuery $reviews, CustomerPublicNames $names): View
    {
        $customerId = $this->customerId();
        $product = Product::query()->whereKey($this->productId)->first([Product::COLUMN_ID, Product::COLUMN_RATING_AVERAGE, Product::COLUMN_RATING_COUNT]);

        return view('catalog::livewire.product-reviews', [
            'thanksName' => $this->sent && $customerId !== null ? $this->thanksName($names->for([$customerId])[$customerId] ?? null) : null,
            'ratingAverage' => $product?->getRatingAverage(),
            'ratingCount' => $product?->getRatingCount() ?? 0,
            'total' => $reviews->count($this->productId),
            'sliderCards' => $reviews->cards($this->productId, $customerId, self::SLIDER_COUNT),
            'cards' => $this->showAll ? $reviews->cards($this->productId, $customerId, $this->limit) : [],
            'signedIn' => $customerId !== null,
            'hasPending' => $customerId !== null && ! $this->sent && $reviews->hasPending($this->productId, $customerId),
            'maxLength' => StoreProductReviewRequest::MAX_LENGTH,
        ]);
    }
}
