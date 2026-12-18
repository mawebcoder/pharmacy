<?php

declare(strict_types=1);

use App\Modules\Payments\Http\Controllers\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

// Back from the gateway (roadmap D7, S23); the fake «bank» page for local and staging until Zarinpal (S36).
// Zibal's lazy mode posts the customer back (owner, 2026-12-18); outside CSRF (bootstrap/app.php).
Route::match(['get', 'post'], '/payment/callback', PaymentCallbackController::class)->middleware('bucket:payment')->name('payments.callback');
Route::livewire('/payment/fake/{authority}', 'payments::fake-gateway')->where('authority', 'FAKE[A-Z0-9]+')->name('payments.fake');
