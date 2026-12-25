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
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * «نظرات» on the product page (owner, 2026-12-24): the approved comments, newest first, 10 at a time, each with the
 * customer's full name, «خریدار این محصول» when they bought it, the date in words («دوم آبان ۱۴۰۵»), «این نظر برایم
 * مفید بود» with its count, and the admin's answer («پاسخ هوتانا») under it. Customers cannot answer each other. A
 * signed-in customer writes a comment that waits for approval; a guest is sent to sign in and comes back here.
 */
final class ProductReviews extends Component
{
    use Interactions;
    use ThrottlesForms;

    public const int PER_PAGE = 10;

    #[Locked]
    public int $productId;

    public string $body = '';

    public int $limit = self::PER_PAGE;

    public bool $sent = false;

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
        $this->sent = true;
    }

    public function toggleHelpful(int $reviewId, ToggleReviewHelpful $toggleHelpful): void
    {
        $customerId = $this->customerId();

        if ($customerId === null) {
            $this->toast()
                ->question('برای رأی دادن وارد حساب شوید', 'می‌خواهید وارد شوید تا بگویید این نظر برایتان مفید بود؟')
                ->confirm('بله، ورود', 'signIn')
                ->cancel('نه')
                ->send();

            return;
        }

        try {
            $_ = $toggleHelpful($customerId, $reviewId);
        } catch (ProductReviewRefused $refused) {
            $this->toast()->warning($refused->getMessage())->send();
        }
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

    private function customerId(): ?int
    {
        $id = auth('customer')->user()?->getAuthIdentifier();

        return $id === null ? null : (int) $id;
    }

    public function render(ProductReviewsQuery $reviews): View
    {
        $customerId = $this->customerId();

        return view('catalog::livewire.product-reviews', [
            'total' => $reviews->count($this->productId),
            'cards' => $reviews->cards($this->productId, $customerId, $this->limit),
            'signedIn' => $customerId !== null,
            'hasPending' => $customerId !== null && ! $this->sent && $reviews->hasPending($this->productId, $customerId),
            'maxLength' => StoreProductReviewRequest::MAX_LENGTH,
        ]);
    }
}
