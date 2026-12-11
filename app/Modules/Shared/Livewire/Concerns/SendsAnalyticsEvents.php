<?php

declare(strict_types=1);

namespace App\Modules\Shared\Livewire\Concerns;

/**
 * Sends one approved GA4 event to the browser (owner, 2026-12-11): an `analytics` event with its name and parameters,
 * which resources/js/components/analytics.js pushes to Google Tag Manager's dataLayer. Nothing is sent while no
 * container is set (services.google_tag_manager.container_id). Parameters never hold personal data; amounts are toman.
 */
trait SendsAnalyticsEvents
{
    /**
     * @param  array<string, mixed>  $params
     */
    protected function sendAnalyticsEvent(string $name, array $params = []): void
    {
        if (blank(config('services.google_tag_manager.container_id'))) {
            return;
        }

        $this->dispatch('analytics', name: $name, params: $params);
    }
}
