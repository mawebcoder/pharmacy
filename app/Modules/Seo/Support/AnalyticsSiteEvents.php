<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

/**
 * The events hutana.ir pushes to Google Tag Manager's dataLayer (resources/js/components/analytics.js and
 * SendsAnalyticsEvents), which the container forwards to GA4: each with its Persian name, its stage of the shopping
 * journey and when it fires. The GA4 and GTM pages of the marketing panel compare what arrived with this list, and the
 * shopping funnel follows FUNNEL in order.
 *
 * @phpstan-type SiteEvent array{label: string, stage: string, fires: string, ecommerce: bool}
 */
final class AnalyticsSiteEvents
{
    /** @var array<string, SiteEvent> */
    public const array EVENTS = [
        'view_item_list' => ['label' => 'دیدن فهرست محصول', 'stage' => 'discovery', 'fires' => 'نمایش یک دسته، برند، برچسب، کالکشن یا نتیجهٔ جستجو.', 'ecommerce' => true],
        'select_item' => ['label' => 'کلیک روی کارت محصول', 'stage' => 'discovery', 'fires' => 'کلیک روی کارت یک محصول در فهرست.', 'ecommerce' => true],
        'filter_list' => ['label' => 'استفاده از فیلتر', 'stage' => 'discovery', 'fires' => 'تغییر فیلتر برند، برچسب، ویژگی، قیمت، موجودی یا تخفیف در فهرست.', 'ecommerce' => false],
        'view_item' => ['label' => 'دیدن صفحهٔ محصول', 'stage' => 'product', 'fires' => 'باز شدن صفحهٔ محصول یا انتخاب نوع دیگر.', 'ecommerce' => true],
        'add_to_wishlist' => ['label' => 'افزودن به علاقه‌مندی‌ها', 'stage' => 'product', 'fires' => 'ذخیرهٔ محصول در علاقه‌مندی‌ها.', 'ecommerce' => true],
        'stock_alert' => ['label' => 'درخواست «خبرم کن»', 'stage' => 'product', 'fires' => 'درخواست خبر شدن از موجود شدن یک محصول ناموجود.', 'ecommerce' => false],
        'pharmacist_chat' => ['label' => 'گفت‌وگو با داروساز', 'stage' => 'product', 'fires' => 'باز کردن گفت‌وگوی واتساپ یا تلگرام داروساز.', 'ecommerce' => false],
        'add_to_cart' => ['label' => 'افزودن به سبد', 'stage' => 'cart', 'fires' => 'بیشتر شدن تعداد یک کالا در سبد.', 'ecommerce' => true],
        'remove_from_cart' => ['label' => 'حذف از سبد', 'stage' => 'cart', 'fires' => 'کم شدن تعداد یا حذف یک کالا از سبد (پس از چند ثانیهٔ «انصراف»).', 'ecommerce' => true],
        'view_cart' => ['label' => 'دیدن سبد خرید', 'stage' => 'cart', 'fires' => 'باز شدن صفحهٔ سبد با کالا.', 'ecommerce' => true],
        'begin_checkout' => ['label' => 'شروع تسویه', 'stage' => 'checkout', 'fires' => 'باز شدن صفحهٔ تسویه با سبد پر.', 'ecommerce' => true],
        'apply_coupon' => ['label' => 'ثبت کوپن', 'stage' => 'checkout', 'fires' => 'پذیرفته شدن یک کد تخفیف در تسویه.', 'ecommerce' => false],
        'add_shipping_info' => ['label' => 'انتخاب نشانی و ارسال', 'stage' => 'checkout', 'fires' => 'تکمیل مرحلهٔ نشانی و روش ارسال.', 'ecommerce' => true],
        'add_payment_info' => ['label' => 'رفتن به پرداخت', 'stage' => 'checkout', 'fires' => 'ثبت سفارش و رفتن به درگاه.', 'ecommerce' => true],
        'payment_failed' => ['label' => 'پرداخت ناموفق', 'stage' => 'checkout', 'fires' => 'بازگشت از درگاه بدون پرداخت (لغو، رد بانک، وصل‌نشدن به درگاه) یا سفارش منقضی، یک بار برای هر تلاش پرداخت.', 'ecommerce' => false],
        'purchase' => ['label' => 'خرید', 'stage' => 'purchase', 'fires' => 'بازگشت از درگاه با سفارش پرداخت‌شده، یک بار برای هر سفارش.', 'ecommerce' => true],
        'login' => ['label' => 'ورود', 'stage' => 'account', 'fires' => 'ورود مشتری با کد پیامکی.', 'ecommerce' => false],
        'sign_up' => ['label' => 'ثبت‌نام', 'stage' => 'account', 'fires' => 'نخستین ورود مشتری تازه.', 'ecommerce' => false],
    ];

    /** The steps of the shopping funnel, in order. */
    public const array FUNNEL = ['view_item_list', 'select_item', 'view_item', 'add_to_cart', 'view_cart', 'begin_checkout', 'add_shipping_info', 'add_payment_info', 'purchase'];

    /** Events GA4 creates by itself once the Google tag loads (automatic and enhanced measurement). */
    public const array AUTOMATIC = [
        'page_view' => 'بازدید صفحه', 'session_start' => 'شروع جلسه', 'first_visit' => 'نخستین بازدید', 'user_engagement' => 'تعامل کاربر',
        'scroll' => 'پیمایش تا پایین صفحه', 'click' => 'کلیک روی لینک بیرونی', 'view_search_results' => 'دیدن نتیجهٔ جستجو',
        'file_download' => 'دانلود فایل', 'form_start' => 'شروع فرم', 'form_submit' => 'ارسال فرم', 'video_start' => 'شروع ویدئو',
        'video_progress' => 'پیشرفت ویدئو', 'video_complete' => 'پایان ویدئو',
    ];

    public const array STAGE_LABELS = [
        'discovery' => 'یافتن محصول', 'product' => 'صفحهٔ محصول', 'cart' => 'سبد', 'checkout' => 'تسویه', 'purchase' => 'خرید', 'account' => 'حساب کاربری',
    ];

    /**
     * Where an event comes from: `site` (one of EVENTS), `automatic` (GA4 itself) or `other`.
     */
    public static function origin(string $event): string
    {
        return match (true) {
            array_key_exists($event, self::EVENTS) => 'site',
            array_key_exists($event, self::AUTOMATIC) => 'automatic',
            default => 'other',
        };
    }

    /**
     * The event's Persian name, or the event name itself when unknown.
     */
    public static function label(string $event): string
    {
        return self::EVENTS[$event]['label'] ?? self::AUTOMATIC[$event] ?? $event;
    }
}
