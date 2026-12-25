<?php

declare(strict_types=1);

use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Models\CouponUsage;
use App\Modules\Catalog\Models\ProductReviewVote;
use App\Modules\Catalog\Models\StockAlert;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Content\Models\WaitlistEntry;
use App\Modules\Identity\Models\Address;
use App\Modules\Identity\Models\OtpCode;
use App\Modules\Media\Models\Media;
use App\Modules\Notifications\Models\SmsLog;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusLog;
use App\Modules\Payments\Models\Payment;
use App\Modules\Pricing\Models\PriceImportRow;
use App\Modules\Pricing\Models\ProviderPriceChange;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Search\Models\SearchLog;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\AnalyticsEventProposalChange;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\CollectionProposal;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\GtmChangeProposalChange;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\MarketingSuggestionEvent;
use App\Modules\Seo\Models\ProductCategoryMove;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Models\SynonymProposal;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Models\TagProposal;
use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shipping\Models\OrderParcel;
use App\Modules\Shipping\Models\ParcelTracking;
use App\Modules\Shipping\Models\TipaxReference;
use App\Modules\Shipping\Models\TipaxShipment;
use App\Modules\System\Models\CommandRun;
use App\Modules\System\Models\IntegrationLog;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

arch('application code uses strict types')
    ->expect(['App', 'Database'])
    ->toUseStrictTypes();

// The SEO MCP server's stdio process ends itself with exit(0) once a newer release has gone live (owner, 2026-12-12).
arch('no debugging calls are left behind')
    ->expect(['dd', 'ddd', 'dump', 'ray', 'var_dump', 'print_r', 'die', 'exit'])
    ->not->toBeUsed()
    ->ignoring(HutanaSeoServer::class);

// config/*.php is not autoloaded, so this covers everything except the config files.
arch('env() is only read in config files')
    ->expect('env')
    ->not->toBeUsed();

// Records are deleted one at a time, so each delete goes through its own checks (decided 2026-11-07).
arch('admin tables have no bulk delete')
    ->expect('App')
    ->not->toUse([DeleteBulkAction::class, ForceDeleteBulkAction::class]);

// Models are written through setters and save(), never mass assigned (roadmap C4, decided 2026-11-07).
arch('models declare no fillable attributes')
    ->expect(['App\\Models', 'App\\Modules'])
    ->not->toHaveAttribute(Fillable::class);

/*
| Production runs on Octane (deploy/README.md): a worker serves many requests, so nothing may carry one request's state
| into the next (owner, 2026-11-29).
*/

/**
 * The application's PHP files outside its tests, as path => contents.
 *
 * @return array<string, string>
 */
function applicationSourceFiles(): array
{
    $files = [];
    $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/app', FilesystemIterator::SKIP_DOTS));

    foreach ($directory as $file) {
        if ($file instanceof SplFileInfo && $file->getExtension() === 'php' && ! str_contains($file->getPathname(), '/Tests/')) {
            $files[$file->getPathname()] = (string) file_get_contents($file->getPathname());
        }
    }

    return $files;
}

test('container bindings are scoped, never singletons', function (): void {
    $singletons = array_keys(array_filter(
        applicationSourceFiles(),
        fn (string $source): bool => preg_match('/->singleton(If)?\(|#\[Singleton\b/', $source) === 1,
    ));

    expect($singletons)->toBe([]);
});

// Filament's static properties are its declarative page and resource settings, and factories only run in tests and
// seeders; anything else keeps per-request values in once() or a scoped binding.
test('classes keep no values in static properties', function (): void {
    $staticProperties = array_keys(array_filter(
        applicationSourceFiles(),
        fn (string $source, string $path): bool => ! str_contains($path, '/Filament/')
            && ! str_contains($path, '/Database/Factories/')
            && preg_match('/^\s*(public|protected|private)\s+static\s+(?!function\b)[^;(]*\$/m', $source) === 1,
        ARRAY_FILTER_USE_BOTH,
    ));

    expect($staticProperties)->toBe([]);
});

/*
| Module boundaries (roadmap C3 rule 1) and the C5 building blocks, generated for every module in app/Modules.
*/
$modules = array_map(basename(...), glob(dirname(__DIR__, 2).'/app/Modules/*', GLOB_ONLYDIR) ?: []);

foreach ($modules as $module) {
    $otherModulesModels = array_values(array_map(
        fn (string $other): string => "App\\Modules\\{$other}\\Models",
        array_diff($modules, [$module]),
    ));

    // The Seo module reads every module's records to audit them for search (owner, 2026-12-10): it may read other
    // modules' models, and its writes are checked by the test after this loop.
    if ($module !== 'Seo') {
        arch("{$module} module does not use other modules' models")
            ->expect("App\\Modules\\{$module}")
            ->not->toUse($otherModulesModels);
    }

    arch("{$module} DTOs are final and readonly")
        ->expect("App\\Modules\\{$module}\\Data")
        ->toBeFinal()
        ->toBeReadonly();

    arch("{$module} models record their changes in the audit log")
        ->expect("App\\Modules\\{$module}\\Models")
        ->toUseTrait(LogsActivity::class)
        // Log tables are records themselves; auditing them would log every log row (the price history tables of S15
        // and S16 and the import rows of S18 are such records). Media rows change on every processing step; changes to what an image belongs to
        // are logged on the owner. Order parcels are written by packing, never by hand, and Tipax's reference lists, parcel statuses and shipments by their syncs and registration. Addresses, wishlists, stock alerts, «مفید بود» votes on comments, carts and waiting-list entries are customers' own rows, written by them, not admin changes. Search Console, GA4 and Tag Manager snapshots are Google's answers, saved by a job. The SEO MCP agent's proposals and marketing records keep their own review trail (reviewer and time on the row, or an append-only status history), and those history tables and the SEO change log are logs themselves.
        ->ignoring([IntegrationLog::class, CommandRun::class, Media::class, SearchLog::class, ProviderPriceChange::class, VariantPrice::class, PriceImportRow::class, SmsLog::class, OtpCode::class, Address::class, Wishlist::class, Cart::class, CartItem::class, CouponUsage::class, OrderItem::class, OrderStatusLog::class, Payment::class, OrderParcel::class, TipaxReference::class, ParcelTracking::class, TipaxShipment::class, SearchConsoleSnapshot::class, AnalyticsSnapshot::class, TagManagerSnapshot::class, StockAlert::class, ProductReviewVote::class, TagProposal::class, SynonymProposal::class, CollectionProposal::class, SeoProposal::class, SeoChange::class, MarketingAnalysis::class, MarketingSuggestion::class, MarketingSuggestionEvent::class, AnalyticsEventProposal::class, AnalyticsEventProposalChange::class, GtmChangeProposal::class, GtmChangeProposalChange::class, ProductCategoryMove::class, WaitlistEntry::class]);

    arch("{$module} enums have Persian labels")
        ->expect("App\\Modules\\{$module}\\Enums")
        ->enums()
        ->toImplement(HasLabel::class);

    arch("{$module} actions are final and invokable")
        ->expect("App\\Modules\\{$module}\\Actions")
        ->toBeFinal()
        ->toBeInvokable();
}

/*
| The Seo module's exception to C3 rule 1 (owner, 2026-12-10): it reads other modules' models, but changes them only
| through their own Actions (SaveTag, AttachProductsToTag, SaveSearchSynonym …). No static write on another module's
| model, no write chained on its query, and no pivot write anywhere in the module.
*/
it('lets the Seo module read other modules\' models but write them only through their Actions', function (): void {
    $modulesPath = dirname(__DIR__, 2).'/app/Modules';
    $foreignModels = array_map(
        fn (string $file): string => basename($file, '.php'),
        array_values(array_filter(glob($modulesPath.'/*/Models/*.php') ?: [], fn (string $file): bool => ! str_contains($file, '/Seo/'))),
    );
    $names = implode('|', $foreignModels);
    $writes = [
        '/\b(?:'.$names.')::(?:create|forceCreate|insert|insertOrIgnore|upsert|destroy|updateOrCreate|firstOrCreate|updateOrInsert)\(/',
        '/\b(?:'.$names.')::query\(\)[^;]*->(?:update|delete|forceDelete|insert|upsert|create|increment|decrement|restore)\(/s',
        '/->(?:attach|sync|syncWithoutDetaching|detach|toggle|updateExistingPivot)\(/',
    ];
    $found = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($modulesPath.'/Seo', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $path = $file->getPathname();

        if (! str_ends_with($path, '.php') || str_contains($path, '/Tests/') || str_contains($path, '/Database/')) {
            continue;
        }

        foreach ($writes as $pattern) {
            if (preg_match($pattern, (string) file_get_contents($path), $match) === 1) {
                $found[] = basename($path).': '.$match[0];
            }
        }
    }

    expect($foreignModels)->toContain('Product', 'Tag', 'SearchSynonym')
        ->and($found)->toBe([]);
});
