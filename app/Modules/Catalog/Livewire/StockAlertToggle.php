<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Livewire;

use App\Modules\Catalog\Actions\ToggleStockAlert;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Queries\CustomerStockAlerts;
use App\Modules\Catalog\Support\AnalyticsItems;
use App\Modules\Catalog\Support\PendingStockAlert;
use App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * Behind every «خبرم کن» button (owner, 2026-12-02), once per page, like the hearts (WishlistToggle): seeds the Alpine
 * «stockAlerts» store with the products the customer waits for and handles the `stock-alert-toggle` browser event.
 * A guest is asked in a toast whether to sign in; on «بله» the product is remembered and the wait starts after sign-in.
 */
final class StockAlertToggle extends Component
{
    use Interactions;
    use SendsAnalyticsEvents;

    public const string WAITING_NOTE = 'وقتی موجود شد یا تخفیف خورد، با پیامک خبرتان می‌کنیم.';

    /** @var list<int> */
    public array $productIds = [];

    public function mount(CustomerStockAlerts $alerts): void
    {
        $customerId = auth('customer')->user()?->getAuthIdentifier();
        $this->productIds = $customerId === null ? [] : $alerts->productIds((int) $customerId);

        if (session()->pull(PendingStockAlert::SAVED_FLASH) === true) {
            $this->toast()->success('خبرتان می‌کنیم', self::WAITING_NOTE)->send();
        }
    }

    #[On('stock-alert-toggle')]
    public function toggle(int $productId, ToggleStockAlert $toggleStockAlert): void
    {
        $customerId = auth('customer')->user()?->getAuthIdentifier();

        if ($customerId === null) {
            $product = Product::query()->active()->find($productId, [Product::COLUMN_ID, Product::COLUMN_NAME_FA]);

            if ($product instanceof Product) {
                $this->toast()
                    ->question('برای «خبرم کن» وارد حساب شوید', 'می‌خواهید وارد شوید تا وقتی «'.$product->getNameFa().'» موجود شد یا تخفیف خورد با پیامک خبرتان کنیم؟')
                    ->confirm('بله، ورود', 'signInToWait', $productId)
                    ->cancel('نه')
                    ->send();
            }

            return;
        }

        $waiting = $toggleStockAlert((int) $customerId, $productId);
        $this->dispatch('stock-alert-updated', productId: $productId, waiting: $waiting);

        if ($waiting && ($item = $this->analyticsItem($productId)) !== null) {
            $this->sendAnalyticsEvent('stock_alert', ['items' => [$item]]);
        }
        $waiting
            ? $this->toast()->success('خبرتان می‌کنیم', self::WAITING_NOTE)->send()
            : $this->toast()->info('دیگر برای این کالا خبرتان نمی‌کنیم')->send();
    }

    /**
     * «بله» on the guest's toast: remember the product and go to sign-in, coming back to this page afterwards.
     */
    public function signInToWait(int $productId): void
    {
        if (auth('customer')->check()) {
            return;
        }

        PendingStockAlert::remember($productId);
        session()->put('url.intended', url()->previous());
        $this->redirectRoute('login', navigate: true);
    }

    /**
     * The product as one GA4 item (its default SKU), or null when it is gone.
     *
     * @return array<string, string|int>|null
     */
    private function analyticsItem(int $productId): ?array
    {
        $product = Product::query()->active()->with(['brand', 'primaryCategory', 'primarySubcategory', 'variants'])->find($productId);

        return $product instanceof Product ? AnalyticsItems::fromProduct($product) : null;
    }

    public function render(): View
    {
        return view('catalog::livewire.stock-alert-toggle');
    }
}
