<?php

declare(strict_types=1);

use App\Modules\Content\Http\Controllers\ServiceWorkerController;
use Illuminate\Support\Facades\Route;

// The home page, built from the admin's widgets (roadmap B5, B9.2, S14).
Route::livewire('/', 'content::home-page')->name('home');

// Static pages written in the admin («صفحه‌های ثابت», roadmap B5, S29).
Route::livewire('/pages/{slug}', 'content::static-page')->name('pages.show');

// The buying and comparison guides: static pages of type article (owner, 2026-12-15).
Route::livewire('/guides', 'content::guides-page')->name('guides.index');

// Frequently asked questions and the contact form (roadmap B5, S29).
Route::livewire('/faq', 'content::faq-page')->name('faq');
Route::livewire('/contact', 'content::contact-page')->name('contact');

// The waiting list while checkout is closed before launch (owner, 2026-12-12).
Route::livewire('/waitlist', 'content::waitlist-page')->name('waitlist');

// The installable app (owner, 2026-12-02): the service worker, and the page it shows when there is no connection.
Route::get('/sw.js', ServiceWorkerController::class)->name('service-worker');
Route::view('/offline', 'content::offline')->name('offline');
