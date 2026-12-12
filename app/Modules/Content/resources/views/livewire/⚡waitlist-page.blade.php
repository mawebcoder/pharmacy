<?php

use App\Modules\Seo\Data\SeoMeta;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * /waitlist before launch (owner, 2026-12-12): the waiting-list form on its own page, linked from the banner on every
 * page. Not indexed; once checkout opens (payments.checkout_enabled) it sends visitors home.
 */
new class extends Component
{
    public function mount(): void
    {
        if (config('payments.checkout_enabled')) {
            $this->redirectRoute('home', navigate: true);
        }
    }

    public function render(): View
    {
        return $this->view()
            ->title('لیست انتظار')
            ->layoutData(['seo' => new SeoMeta(
                description: 'فروش آنلاین هوتانا به‌زودی شروع می‌شود؛ نام و شمارهٔ موبایلتان را بگذارید تا روز شروع فروش با پیامک خبرتان کنیم.',
                noindex: true,
            )]);
    }
};
?>

<div class="mx-auto max-w-md">
    <h1 class="mb-4 text-xl font-bold text-ink-900">لیست انتظار</h1>
    <livewire:content::waitlist-form source="page" />
</div>
