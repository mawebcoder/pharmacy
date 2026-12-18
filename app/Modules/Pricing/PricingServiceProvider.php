<?php

declare(strict_types=1);

namespace App\Modules\Pricing;

use App\Modules\Catalog\Events\PricingInputsChanged;
use App\Modules\Pricing\Actions\KeepPriceImportFile;
use App\Modules\Pricing\Listeners\QueuePriceRecalculation;
use App\Modules\Shared\ModuleServiceProvider;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class PricingServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Event::listen(PricingInputsChanged::class, QueuePriceRecalculation::class);

        // Every uploaded price file is kept on the price imports disk (owner, 2026-12-18).
        Import::creating(fn (Import $import) => app(KeepPriceImportFile::class)($import));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Safety net for prices (roadmap D9): re-price every SKU at 03:00 Tehran time; only real changes are recorded.
            $schedule->command('pricing:recalculate')->dailyAt('03:00')->timezone((string) config('app.display_timezone'))->onOneServer();
        });
    }
}
