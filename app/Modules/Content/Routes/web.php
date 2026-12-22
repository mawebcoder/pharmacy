<?php

declare(strict_types=1);

use App\Modules\Content\Http\Controllers\AgentBannerUploadController;
use App\Modules\Content\Http\Controllers\ServiceWorkerController;
use App\Modules\Content\Support\AgentBannerUpload;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// The home page, built from the admin's widgets (roadmap B5, B9.2, S14).
Route::livewire('/', 'content::home-page')->name('home');

// Static pages written in the admin («صفحه‌های ثابت», roadmap B5, S29).
Route::livewire('/pages/{slug}', 'content::static-page')->name('pages.show');

// «مجلهٔ سلامت»: the guides, static pages of type article (owner, 2026-12-15); at /mag since 2026-12-23, the old
// /guides address answers 301.
Route::livewire('/mag', 'content::guides-page')->name('guides.index');
Route::permanentRedirect('/guides', '/mag');

// Frequently asked questions and the contact form (roadmap B5, S29).
Route::livewire('/faq', 'content::faq-page')->name('faq');
Route::livewire('/contact', 'content::contact-page')->name('contact');

// The waiting list while checkout is closed before launch (owner, 2026-12-12).
Route::livewire('/waitlist', 'content::waitlist-page')->name('waitlist');

// The installable app (owner, 2026-12-02): the service worker, and the page it shows when there is no connection.
Route::get('/sw.js', ServiceWorkerController::class)->name('service-worker');
Route::view('/offline', 'content::offline')->name('offline');

// The artworks of a banner the agent designed (skill hutana-banners, owner, 2026-12-22): only through the signed one-time
// link of the MCP tool content_create_banner; the banner is created switched off. A curl upload carries no session, so
// the route runs without one (and so without CSRF); the signature is the guard.
Route::post('/agent/banners/upload', AgentBannerUploadController::class)
    ->middleware(['signed', 'bucket:uploads'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->name(AgentBannerUpload::ROUTE);
