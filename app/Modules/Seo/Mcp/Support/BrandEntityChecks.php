<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Content\Models\Page;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\PersianDigits;

/**
 * The store as one entity (hutana-seo-mcp, SEO engineering report): the name, phone, email and address must read the
 * same in the OnlineStore JSON-LD, on /contact and in the footer, and the trust pages Google and shoppers look for
 * (about, terms, privacy, returns, shipping, payment methods, licences) must be published.
 */
final readonly class BrandEntityChecks
{
    /** Slugs of the trust pages (DraftPagesSeeder creates them as drafts). */
    public const array TRUST_PAGES = ['about', 'terms', 'privacy', 'returns', 'shipping', 'payment-methods', 'licenses'];

    public function __construct(private AppPageRenderer $renderer, private StoreSettings $settings) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function run(): array
    {
        try {
            $home = $this->renderer->render('/');
            $contact = $this->renderer->render('/contact');
        } catch (SeoProposalRefused) {
            return [];
        }

        $issues = [];
        $store = collect($home->jsonLd)->first(fn (array $block): bool => in_array($block['@type'] ?? null, ['OnlineStore', 'Organization', 'Store'], true)) ?? [];
        $website = collect($home->jsonLd)->first(fn (array $block): bool => ($block['@type'] ?? null) === 'WebSite') ?? [];
        $name = (string) config('app.display_name');

        foreach (['OnlineStore' => $store['name'] ?? null, 'WebSite' => $website['name'] ?? null] as $source => $value) {
            if ($value !== null && $value !== $name) {
                $issues[] = SeoIssue::make('nap_inconsistent', "The store name is «{$value}» in the {$source} JSON-LD but «{$name}» elsewhere.", []);
            }
        }

        $details = array_filter([
            'phone' => $this->settings->phone(),
            'email' => $this->settings->email(),
            'address' => $this->settings->address(),
        ]);
        $storeJson = self::normalize((string) json_encode($store, JSON_UNESCAPED_UNICODE));
        $contactJson = self::normalize((string) json_encode($contact->jsonLd, JSON_UNESCAPED_UNICODE));

        foreach ($details as $field => $value) {
            $value = self::normalize($value);
            $missing = array_keys(array_filter([
                'OnlineStore JSON-LD' => ! str_contains($storeJson, $value),
                '/contact page' => ! str_contains(self::normalize($contact->bodyText), $value),
                '/contact JSON-LD' => $field !== 'address' && ! str_contains($contactJson, $value),
                'footer' => ! str_contains(self::normalize($home->bodyText), $value),
            ]));

            if ($missing !== []) {
                $issues[] = SeoIssue::make('nap_inconsistent', "The store {$field} from the settings is missing or written differently in: ".implode(', ', $missing).'. Name, address and phone should read the same everywhere.', []);
            }
        }

        $published = Page::query()->whereIn(Page::COLUMN_SLUG, self::TRUST_PAGES)->where(Page::COLUMN_IS_ACTIVE, true)->pluck(Page::COLUMN_SLUG)->all();
        $unpublished = array_values(array_diff(self::TRUST_PAGES, $published));

        if ($unpublished !== []) {
            $issues[] = SeoIssue::make('trust_page_unpublished', 'Trust pages still unpublished or missing: '.implode(', ', $unpublished).'. Shoppers and Google look for who runs the store, its rules and its return and shipping terms (E-E-A-T); write and publish them in «صفحه‌های ثابت».', ['slugs' => $unpublished]);
        }

        return $issues;
    }

    /**
     * Digits in Latin, without spaces, dashes or the +98 prefix difference, for comparing phones and addresses.
     */
    private static function normalize(string $text): string
    {
        $text = PersianDigits::toLatin(mb_strtolower(str_replace("\u{200C}", ' ', $text)));

        return (string) preg_replace(['/\+98/', '/[\s\-()\/\\\\]+/u'], ['0', ''], $text);
    }
}
