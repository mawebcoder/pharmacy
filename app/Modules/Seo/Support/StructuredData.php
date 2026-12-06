<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Orders\Queries\OrderReturns;
use App\Modules\Settings\Queries\StoreSettings;

/**
 * Shared schema.org JSON-LD blocks (roadmap S38): BreadcrumbList, FAQPage, ContactPage, the pharmacists' AboutPage,
 * the store as OnlineStore with its WebSite search box, and the return policy and shipping details that the store and
 * every product offer carry. The Product block is Catalog's (Catalog\Support\ProductSeo).
 */
final class StructuredData
{
    /** Ready to send in 0–1 working day, then 1–3 working days with Tipax anywhere in Iran (owner, 2026-12-06). */
    public const array HANDLING_DAYS = [0, 1];

    public const array TRANSIT_DAYS = [1, 3];

    /**
     * @param  list<array{name: string, url: string}>  $trail  from the home page down to the current page
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], $trail, array_keys($trail)),
        ];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $questions  answers as plain text
     * @return array<string, mixed>
     */
    public static function faqPage(array $questions): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $questions),
        ];
    }

    /**
     * The store and its search box, for the home page.
     *
     * @return list<array<string, mixed>>
     */
    public static function store(StoreSettings $settings): array
    {
        $name = (string) config('app.display_name');

        return [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'OnlineStore',
                'name' => $name,
                'url' => url('/'),
                // A square raster logo: Google does not use SVG logos for the knowledge panel.
                'logo' => url('/icon-512.png'),
                'description' => SeoDefaults::DESCRIPTION,
                'telephone' => $settings->phone(),
                'email' => $settings->email(),
                'address' => $settings->address() === null ? null : ['@type' => 'PostalAddress', 'streetAddress' => $settings->address(), 'addressCountry' => 'IR'],
                'sameAs' => array_map(fn (array $link): string => $link['url'], $settings->socialLinks()) ?: null,
                'hasMerchantReturnPolicy' => self::returnPolicy(),
            ], fn (mixed $value): bool => $value !== null && $value !== ''),
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $name,
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/search').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];
    }

    /**
     * «تماس با ما» as a ContactPage about the store, with its contact point (phone and email from the store settings,
     * when set).
     *
     * @return array<string, mixed>
     */
    public static function contactPage(StoreSettings $settings, string $url): array
    {
        $contactPoint = array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'telephone' => $settings->phone(),
            'email' => $settings->email(),
            'areaServed' => 'IR',
            'availableLanguage' => 'fa',
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
            'url' => $url,
            'mainEntity' => array_filter([
                '@type' => 'OnlineStore',
                'name' => (string) config('app.display_name'),
                'url' => url('/'),
                'contactPoint' => isset($contactPoint['telephone']) || isset($contactPoint['email']) ? $contactPoint : null,
            ], fn (mixed $value): bool => $value !== null),
        ];
    }

    /**
     * The store's pharmacists as people working for it, the responsible one first (E-E-A-T for health products):
     * name, role, council number and bio.
     *
     * @param  list<array{name: string, responsible: bool, license: string, bio: ?string}>  $pharmacists
     * @return array<string, mixed>
     */
    public static function pharmacists(array $pharmacists, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            'url' => $url,
            'mainEntity' => array_map(fn (array $pharmacist): array => array_filter([
                '@type' => 'Person',
                'name' => $pharmacist['name'],
                'jobTitle' => $pharmacist['responsible'] ? 'داروساز مسئول' : 'داروساز',
                'identifier' => ['@type' => 'PropertyValue', 'name' => 'شماره نظام پزشکی', 'value' => $pharmacist['license']],
                'description' => $pharmacist['bio'],
                'worksFor' => ['@type' => 'OnlineStore', 'name' => (string) config('app.display_name'), 'url' => url('/')],
            ], fn (mixed $value): bool => $value !== null && $value !== ''), $pharmacists),
        ];
    }

    /**
     * Returns as the store takes them (owner, 2026-12-06): asked for within OrderReturns::CUSTOMER_REQUEST_HOURS of
     * delivery, collected by Tipax, and refunded in full (the pickup is not taken off the refund).
     *
     * @return array<string, mixed>
     */
    public static function returnPolicy(): array
    {
        return [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'IR',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => (int) ceil(OrderReturns::CUSTOMER_REQUEST_HOURS / 24),
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/FreeReturn',
        ];
    }

    /**
     * Delivery anywhere in Iran: HANDLING_DAYS to send, TRANSIT_DAYS on the way. No rate: Tipax prices each order by
     * city and weight at checkout, so any fixed price here would be wrong for most shoppers.
     *
     * @return array<string, mixed>
     */
    public static function shippingDetails(): array
    {
        $days = fn (array $range): array => ['@type' => 'QuantitativeValue', 'minValue' => $range[0], 'maxValue' => $range[1], 'unitCode' => 'DAY'];

        return [
            '@type' => 'OfferShippingDetails',
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'IR'],
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => $days(self::HANDLING_DAYS),
                'transitTime' => $days(self::TRANSIT_DAYS),
            ],
        ];
    }

    public static function absolute(?string $url): ?string
    {
        return $url === null || $url === '' ? null : url($url);
    }
}
