<?php

declare(strict_types=1);

namespace App\Modules\Profile\Livewire;

use App\Modules\Catalog\Queries\CustomerReviews;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * «نظرات من» (roadmap B9.9; owner, 2026-12-24): the signed-in customer's comments, newest first, 10 per page, each with
 * its product, date, status («در انتظار تأیید», «تأییدشده», «ردشده») and «پاسخ هوتانا» when there is one.
 */
final class Reviews extends Component
{
    use WithPagination;

    public function render(CustomerReviews $reviews): View
    {
        return view('profile::livewire.reviews', [
            'reviews' => $reviews->forCustomer((int) (auth('customer')->user()?->getAuthIdentifier() ?? abort(401))),
        ])->title('نظرات من');
    }
}
