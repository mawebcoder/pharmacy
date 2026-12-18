<?php

declare(strict_types=1);

use App\Modules\Payments\Http\Controllers\PaymentCallbackController;
use App\Modules\Payments\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// Back from the gateway (roadmap D7, S23); the fake «bank» page for local and staging until Zarinpal (S36).
Route::get('/payment/callback', PaymentCallbackController::class)->middleware('bucket:payment')->name('payments.callback');
// Zibal's lazy webhook, posted to the same address (owner, 2026-12-18); outside CSRF (bootstrap/app.php).
Route::post('/payment/callback', PaymentWebhookController::class)->middleware('bucket:payment')->name('payments.webhook');
Route::livewire('/payment/fake/{authority}', 'payments::fake-gateway')->where('authority', 'FAKE[A-Z0-9]+')->name('payments.fake');
