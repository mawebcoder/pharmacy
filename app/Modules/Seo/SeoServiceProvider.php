<?php

declare(strict_types=1);

namespace App\Modules\Seo;

use App\Modules\Seo\Jobs\RefreshAnalyticsSnapshots;
use App\Modules\Seo\Jobs\RefreshSearchConsoleSnapshots;
use App\Modules\Seo\Listeners\RecordSlugRedirects;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Support\ListingSharePreview;
use App\Modules\Shared\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Laravel\Mcp\Facades\Mcp;

/**
 * SEO (roadmap S38): <x-seo::head> in the layout, sitemaps and robots.txt (Routes/web.php), and redirects: old
 * addresses are sent on before routing (RedirectOldPaths, a global middleware in bootstrap/app.php), and a slug change
 * records its own redirect. The internal SEO MCP server (hutana-seo-mcp) runs locally only: `php artisan mcp:start
 * hutana-seo`, over SSH; there is no HTTP endpoint.
 */
final class SeoServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Filled in by a page's product list for its link preview; scoped, so an Octane worker never shows one page's
        // products on the next page's preview.
        $this->app->scoped(ListingSharePreview::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Any model with slug addresses (Shared\Contracts\HasSlugAddresses), without naming other modules' models.
        Event::listen('eloquent.updated: *', [RecordSlugRedirects::class, 'handle']);

        Mcp::local('hutana-seo', HutanaSeoServer::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // The marketing panel's saved Search Console refreshes, kept services.search_console.snapshot_retention_days.
            $schedule->command('model:prune', ['--model' => [SearchConsoleSnapshot::class]])->daily()->onOneServer();
            // The marketing panel's Search Console data, fetched fresh every night at 04:00 Tehran time, when deploys are
            // unlikely (owner, 2026-12-09; moved from 00:00 on 2026-12-23).
            $schedule->job(new RefreshSearchConsoleSnapshots)->dailyAt('04:00')->timezone((string) config('app.display_timezone'))->onOneServer();
            // The GA4 and Tag Manager pages: saved refreshes pruned, and fetched fresh every night at 00:15 (owner, 2026-12-19).
            $schedule->command('model:prune', ['--model' => [AnalyticsSnapshot::class, TagManagerSnapshot::class]])->daily()->onOneServer();
            $schedule->job(new RefreshAnalyticsSnapshots)->dailyAt('00:15')->timezone((string) config('app.display_timezone'))->onOneServer();
        });
    }
}
