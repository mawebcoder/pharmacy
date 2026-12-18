<?php

declare(strict_types=1);

use App\Modules\Payments\Http\Controllers\PaymentCallbackController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Back from the gateway (roadmap D7, S23); the fake «bank» page for local and staging until Zarinpal (S36).
// Zibal's lazy mode posts the customer back (owner, 2026-12-18). That cross-site POST carries no session cookie
// (SameSite=Lax), so a session started here would overwrite the customer's cookie and log them out: the route runs
// without a session (and so without CSRF), and its redirect, a top-level GET, brings the customer's cookie back.
Route::match(['get', 'post'], '/payment/callback', PaymentCallbackController::class)
    ->middleware('bucket:payment')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->name('payments.callback');
Route::livewire('/payment/fake/{authority}', 'payments::fake-gateway')->where('authority', 'FAKE[A-Z0-9]+')->name('payments.fake');
