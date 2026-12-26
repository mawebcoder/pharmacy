<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Enums\MarketingSkill;

/**
 * Where each page of the marketing panel («بازاریابی») gets its data (owner, 2026-12-10), for its «راهنما» panel: the
 * server, the Google API or tool and how it refreshes; each figure with its technical name in that source (GA4's
 * sessionKeyEventRate for «نرخ تبدیل», the Search Console API's ctr for «CTR»); and how to use the data.
 *
 * @phpstan-type Field array{label: string, name: string, origin: string, meaning: string}
 * @phpstan-type DataSource array{source: array<string, string>, fields: list<Field>, usage: array<string, string>}
 */
final class MarketingDataSources
{
    private const string MCP_SERVER = 'سرور MCP به نام hutana-seo که روی سرور اصلی هوتانا اجرا می‌شود (در Claude Code با نام hutana-seo-prod، از راه SSH با کاربر deploy). مهارت در Claude Code ابزارهای این سرور را صدا می‌زند و نتیجه را با ابزار marketing_save_analysis در جدول marketing_analyses ذخیره می‌کند؛ این صفحه همان رکورد را نشان می‌دهد و خودش به گوگل وصل نمی‌شود.';

    private const string GSC_API = 'Google Search Console API (searchconsole.googleapis.com و webmasters v3)، ویژگی sc-domain:hutana.ir، با حساب سرویس GSC_CREDENTIALS، فقط خواندنی.';

    private const string GA4_API = 'Google Analytics Data API (analyticsdata.googleapis.com، متدهای runReport و runRealtimeReport) و Admin API (analyticsadmin.googleapis.com، keyEvents)، پراپرتی GA4_PROPERTY_ID (۵۶۹۰۶۶۷۶۹، استریم G-QKEX48M80L)، با همان حساب سرویس سرچ کنسول، فقط خواندنی.';

    /**
     * The five Search Console pages, which read the panel's own snapshots, not the MCP server.
     *
     * @param  'overview'|'queries'|'pages'|'indexing'|'segments'  $page
     * @return DataSource
     */
    public static function searchConsole(string $page): array
    {
        $source = [
            'سرور' => 'خود سرور اصلی هوتانا (همین پنل)، نه سرور MCP و نه مهارت‌ها.',
            'منبع' => self::GSC_API,
            'به‌روزرسانی' => 'کار صف BuildSearchConsoleSnapshot هر شب ساعت ۰۴:۰۰ به وقت ایران، یا دکمهٔ «به‌روزرسانی از گوگل». هر بار یک اسنپ‌شات در جدول search_console_snapshots ذخیره می‌شود و صفحه آخرین اسنپ‌شات آماده را برای بازه و مقایسهٔ انتخاب‌شده نشان می‌دهد. ارقام گوگل حدود سه روز بعد قطعی می‌شوند، برای همین بازه سه روز پیش تمام می‌شود.',
        ];
        $metrics = [
            self::field('کلیک', 'clicks', 'searchAnalytics.query', 'تعداد کلیک روی لینک هوتانا در نتایج گوگل.'),
            self::field('نمایش', 'impressions', 'searchAnalytics.query', 'چند بار لینک هوتانا در نتایج دیده شد.'),
            self::field('CTR', 'ctr', 'searchAnalytics.query', 'clicks ÷ impressions، عددی بین ۰ و ۱ که درصد نشان داده می‌شود.'),
            self::field('میانگین جایگاه', 'position', 'searchAnalytics.query', 'میانگین بالاترین رتبهٔ هوتانا در هر نمایش؛ ۱ یعنی اول.'),
        ];

        return match ($page) {
            'overview' => [
                'source' => [...$source, 'ابعاد' => 'بدون بُعد (جمع کل) و بُعد date (روز به روز)، برای این دوره و دورهٔ مقایسه.'],
                'fields' => [
                    ...$metrics,
                    self::field('روز', 'date', 'dimension', 'هر ردیف نمودار روزانه.'),
                    self::field('دورهٔ مقایسه', 'baseline', 'snapshot: totals.baseline, daily.baseline', 'همان روزها قبل از این دوره، یا همین بازه در سال قبل.'),
                ],
                'usage' => [
                    'روند کلی' => 'هر هفته کارت‌ها را با دورهٔ قبل مقایسه کنید؛ افت کلیک با نمایش ثابت یعنی CTR افتاده (عنوان و توضیح‌ها)، افت نمایش یعنی رتبه یا ایندکس.',
                    'پیدا کردن روز مشکل' => 'در نمودار روزانه روزی که کلیک ناگهان افتاده را پیدا کنید و با تاریخ انتشار یا تغییر سایت تطبیق دهید.',
                ],
            ],
            'queries' => [
                'source' => [...$source, 'ابعاد' => 'بُعد query (عبارت جستجو)، و query با page برای اینکه هر عبارت کدام صفحه را آورده.'],
                'fields' => [
                    self::field('عبارت جستجو', 'query', 'dimension', 'آنچه مردم در گوگل نوشتند؛ عبارت‌های خیلی کم‌تکرار را گوگل پنهان می‌کند.'),
                    ...$metrics,
                    self::field('نزدیک صفحهٔ اول', 'striking', 'snapshot: position 4–20', 'عبارت‌هایی با جایگاه ۴ تا ۲۰ و نمایش کافی.'),
                    self::field('برند و عمومی', 'brand_split', 'snapshot: query تطبیق‌شده با نام هوتانا و برندها', 'سهم جستجوی نام هوتانا و برندها در برابر جستجوی عمومی محصول یا نیاز.'),
                    self::field('صفحهٔ هر عبارت', 'page', 'dimension (query + page)', 'کدام نشانی برای آن عبارت آمده.'),
                ],
                'usage' => [
                    'فرصت سریع' => 'عبارت‌های «نزدیک صفحهٔ اول» با نمایش زیاد را بردارید و صفحه‌شان را بهتر کنید (عنوان، متن، لینک داخلی).',
                    'عنوان بهتر' => 'عبارت‌های پرنمایش با CTR کم را به عنوان و توضیح متا تبدیل کنید.',
                    'محتوای تازه' => 'عبارت‌هایی که صفحهٔ درستی ندارند یا صفحهٔ اشتباهی برایشان می‌آید، با /hutana-landing-pages بررسی کنید.',
                ],
            ],
            'pages' => [
                'source' => [...$source, 'ابعاد' => 'بُعد page (نشانی)، با نوع صفحه که از مسیر نشانی حدس زده می‌شود.'],
                'fields' => [
                    self::field('صفحه', 'page → path', 'dimension', 'نشانی صفحه، بدون دامنه.'),
                    self::field('نوع صفحه', 'type', 'SearchConsoleReport::pageType()', 'محصول، دسته، برند، کالکشن، برچسب، صفحهٔ ثابت یا خانه.'),
                    ...$metrics,
                    self::field('CTR کم برای جایگاه', 'ctr_anomalies', 'snapshot', 'صفحه‌هایی که CTR شان از انتظار برای جایگاهشان کمتر است، با عنوان و توضیح فعلی.'),
                    self::field('تغییر کلیک', 'clicks_change', 'snapshot: merge(page)', 'تفاوت کلیک این دوره با دورهٔ مقایسه.'),
                ],
                'usage' => [
                    'صفحه‌های رو به افت' => 'صفحه‌های قرمز «بیشترین افت» را اول بررسی کنید: ایندکس، تغییر عنوان، موجودی.',
                    'بازنویسی عنوان' => 'برای صفحه‌های «CTR کم» عنوان و توضیح را در فرم همان محصول یا دسته در پنل عوض کنید.',
                ],
            ],
            'indexing' => [
                'source' => [...$source, 'نقاط API' => 'urlInspection.index.inspect برای صفحه‌های پرکلیک (تا GSC_INSPECTION_LIMIT صفحه هر بار) و sitemaps.list برای نقشه‌های سایت.'],
                'fields' => [
                    self::field('وضعیت ایندکس', 'indexStatusResult.coverageState', 'urlInspection', 'مثلاً Submitted and indexed یا Crawled - currently not indexed.'),
                    self::field('نتیجه', 'indexStatusResult.verdict', 'urlInspection', 'PASS، NEUTRAL یا FAIL.'),
                    self::field('نشانی اصلی گوگل', 'googleCanonical / userCanonical', 'urlInspection', 'اگر یکی نباشند، گوگل نشانی دیگری را اصلی می‌داند.'),
                    self::field('آخرین خزش', 'lastCrawlTime', 'urlInspection', 'آخرین باری که ربات گوگل صفحه را خواند.'),
                    self::field('نقشهٔ سایت', 'path, contents[].submitted, errors, warnings, lastDownloaded', 'sitemaps.list', 'نشانی نقشه، تعداد نشانی‌ها، خطاها و آخرین خوانده‌شدن.'),
                ],
                'usage' => [
                    'صفحهٔ ایندکس‌نشده' => 'صفحه‌ای که ایندکس نیست در گوگل نمی‌آید؛ با «بررسی یک نشانی» دوباره بپرسید و اگر مشکل از canonical یا noindex است، به برنامه‌نویس بدهید.',
                    'نقشهٔ سایت' => 'خطای نقشه یا تاریخ خواندن قدیمی را در Search Console بررسی کنید.',
                ],
            ],
            'segments' => [
                'source' => [...$source, 'ابعاد' => 'device، country، searchAppearance، و نوع جستجو (type: web، image، video، discover، news).'],
                'fields' => [
                    self::field('دستگاه', 'device', 'dimension', 'MOBILE، DESKTOP یا TABLET.'),
                    self::field('کشور', 'country', 'dimension', 'کد سه‌حرفی، مثلاً irn برای ایران.'),
                    self::field('نمایش ویژه', 'searchAppearance', 'dimension', 'نوع نمایش ویژه در نتایج، مثل اطلاعات محصول.'),
                    self::field('نوع جستجو', 'type', 'searchAnalytics.query', 'وب، تصویر، ویدئو، Discover یا اخبار.'),
                    ...$metrics,
                ],
                'usage' => [
                    'موبایل' => 'اگر جایگاه موبایل خیلی بدتر از کامپیوتر است، سرعت و چیدمان موبایل را با /product-ux-codebase-growth بررسی کنید.',
                    'تصویر و Discover' => 'کلیک از جستجوی تصویر یعنی عکس محصول‌ها مهم‌اند؛ متن جایگزین و کیفیت عکس را بهتر کنید.',
                ],
            ],
        };
    }

    /**
     * The GA4 pages, which read the panel's own GA4 snapshots, not the MCP server.
     *
     * @param  'overview'|'acquisition'|'pages'|'products'|'funnel'|'events'|'audience'|'behavior'  $page
     * @return DataSource
     */
    public static function googleAnalytics(string $page): array
    {
        $source = [
            'سرور' => 'خود سرور اصلی هوتانا (همین پنل)، نه سرور MCP.',
            'منبع' => self::GA4_API,
            'به‌روزرسانی' => 'کار صف BuildAnalyticsSnapshot هر شب ساعت ۰۰:۱۵ به وقت ایران، هر بار که مهارتی از بازاریابی اجرا شود (ابزار marketing_refresh_google_reports)، یا دکمهٔ «به‌روزرسانی از گوگل». هر بار یک اسنپ‌شات در جدول analytics_snapshots ذخیره می‌شود و صفحه آخرین اسنپ‌شات آماده را برای بازه و مقایسهٔ انتخاب‌شده نشان می‌دهد. بازه دیروز تمام می‌شود.',
            'مبلغ‌ها' => 'تومان، با برچسب USD در GA4 (GA4 ریال ندارد).',
        ];
        $session = [
            self::field('جلسه', 'sessions', 'runReport metric', 'تعداد جلسه‌ها.'),
            self::field('کاربر', 'activeUsers', 'runReport metric', 'کاربرهای فعال در بازه.'),
            self::field('نرخ تعامل', 'engagementRate', 'runReport metric', 'engagedSessions ÷ sessions.'),
            self::field('رویداد کلیدی', 'keyEvents', 'runReport metric', 'تعداد رویدادهای کلیدی (مثل purchase).'),
            self::field('خرید', 'ecommercePurchases', 'runReport metric', 'تعداد رویدادهای purchase.'),
            self::field('درآمد', 'purchaseRevenue', 'runReport metric', 'جمع value رویدادهای purchase، تومان.'),
        ];
        $items = [
            self::field('دیده‌شدن', 'itemsViewed', 'runReport metric (item-scoped)', 'چند بار کالا در view_item آمد.'),
            self::field('افزودن به سبد', 'itemsAddedToCart', 'runReport metric', 'تعداد کالا در add_to_cart.'),
            self::field('تسویه', 'itemsCheckedOut', 'runReport metric', 'تعداد کالا در begin_checkout.'),
            self::field('خرید', 'itemsPurchased', 'runReport metric', 'تعداد کالا در purchase.'),
            self::field('درآمد کالا', 'itemRevenue', 'runReport metric', 'قیمت × تعداد کالاهای خریده‌شده، تومان.'),
        ];

        return match ($page) {
            'overview' => [
                'source' => [...$source, 'گزارش‌ها' => 'بدون بُعد (جمع کل) و بُعد date (روز به روز)، برای این دوره و دورهٔ مقایسه؛ «همین حالا» از runRealtimeReport، زنده و بدون ذخیره.'],
                'fields' => [
                    ...$session,
                    self::field('بازدید صفحه', 'screenPageViews', 'runReport metric', 'تعداد باز شدن صفحه‌ها.'),
                    self::field('افزودن به سبد', 'addToCarts', 'runReport metric', 'تعداد رویدادهای add_to_cart.'),
                    self::field('نرخ تبدیل', 'sessionKeyEventRate', 'runReport metric', 'سهم جلسه‌های دارای رویداد کلیدی.'),
                    self::field('میانگین سفارش', 'averagePurchaseRevenue', 'runReport metric', 'درآمد ÷ تعداد خرید، تومان.'),
                    self::field('میانگین مدت جلسه', 'averageSessionDuration', 'runReport metric', 'ثانیه.'),
                ],
                'usage' => [
                    'هفتگی' => 'هر هفته کارت‌ها را با دورهٔ قبل مقایسه کنید؛ افت جلسه را در «منابع ورودی» و افت خرید را در «قیف خرید» دنبال کنید.',
                    'واقعیت فروش' => 'عدد فروش واقعی در پنل سفارش‌هاست؛ GA4 به خاطر مسدودکننده‌های تبلیغ و بستن صفحه کمی کمتر می‌شمارد. برای روند به GA4 تکیه کنید.',
                ],
            ],
            'acquisition' => [
                'source' => [...$source, 'ابعاد' => 'sessionDefaultChannelGroup (با مقایسه)، sessionSourceMedium و sessionCampaignName.'],
                'fields' => [
                    self::field('کانال', 'sessionDefaultChannelGroup', 'dimension', 'Organic Search، Direct، Referral، Organic Social و … .'),
                    self::field('منبع / رسانه', 'sessionSourceMedium', 'dimension', 'مثل google / organic.'),
                    self::field('کمپین', 'sessionCampaignName', 'dimension', 'مقدار utm_campaign لینک‌ها.'),
                    ...$session,
                ],
                'usage' => [
                    'تبلیغ و پیامک' => 'به لینک‌های پیامک و پست‌ها utm_source، utm_medium و utm_campaign بدهید تا نتیجهٔ هر کدام جدا در «کمپین» دیده شود.',
                    'سئو' => 'جلسه‌های «جستجوی گوگل» را با کلیک‌های سرچ کنسول مقایسه کنید.',
                ],
            ],
            'pages' => [
                'source' => [...$source, 'ابعاد' => 'pagePath (همهٔ بازدیدها) و landingPage (نخستین صفحهٔ جلسه)، هر دو با مقایسه.'],
                'fields' => [
                    self::field('صفحه', 'pagePath', 'dimension', 'مسیر صفحه بدون دامنه.'),
                    self::field('صفحهٔ ورود', 'landingPage', 'dimension', 'نخستین صفحهٔ جلسه.'),
                    self::field('بازدید صفحه', 'screenPageViews', 'runReport metric', 'تعداد باز شدن.'),
                    self::field('نرخ پرش', 'bounceRate', 'runReport metric', '۱ − نرخ تعامل.'),
                    ...$session,
                ],
                'usage' => [
                    'اول ورودها' => 'صفحه‌های ورود با جلسهٔ زیاد و تعامل کم را اول بهتر کنید؛ همان‌ها از سرچ کنسول و تبلیغ ترافیک می‌گیرند.',
                ],
            ],
            'products' => [
                'source' => [...$source, 'ابعاد' => 'itemId و itemName، itemBrand، itemCategory و itemListName (فقط این دوره).'],
                'fields' => [
                    self::field('محصول', 'itemId / itemName', 'item dimension', 'کد SKU و نام فارسی که سایت در items می‌فرستد.'),
                    self::field('برند', 'itemBrand', 'item dimension', 'item_brand در رویدادها.'),
                    self::field('دسته', 'itemCategory', 'item dimension', 'item_category (دستهٔ اصلی).'),
                    self::field('فهرست', 'itemListName', 'item dimension', 'item_list_name، مثل category_2.'),
                    ...$items,
                    self::field('نمایش و کلیک در فهرست', 'itemsViewedInList / itemsClickedInList', 'runReport metric', 'از view_item_list و select_item.'),
                ],
                'usage' => [
                    'محصول گیرکرده' => 'محصول پربازدید بی‌سبد را با قیمت رقیب، عکس و توضیح بررسی کنید.',
                    'پرفروش' => 'پرفروش‌ها را در صفحهٔ اصلی و کالکشن‌ها نگه دارید و موجودی‌شان را زودتر سفارش دهید.',
                ],
            ],
            'funnel' => [
                'source' => [...$source, 'گزارش' => 'eventName با فیلتر رویدادهای قیف ('.implode('، ', AnalyticsSiteEvents::FUNNEL).')، جدا برای deviceCategory و sessionDefaultChannelGroup.'],
                'fields' => [
                    self::field('مرحله', 'eventName', 'dimension', 'یکی از رویدادهای قیف.'),
                    self::field('کاربر', 'totalUsers', 'runReport metric', 'کاربرانی که دست‌کم یک بار آن رویداد را داشتند.'),
                    self::field('رویداد', 'eventCount', 'runReport metric', 'تعداد بارهای آن رویداد.'),
                    self::field('ماندن نسبت به قبل', 'users ÷ users(previous step)', 'محاسبهٔ پنل', 'سهم کاربرانی که از مرحلهٔ قبل به این مرحله رسیدند.'),
                ],
                'usage' => [
                    'اولویت' => 'مرحلهٔ «بیشترین ریزش» در «تحلیل» را اول بهتر کنید و بعد از دو هفته دوباره نگاه کنید.',
                ],
            ],
            'events' => [
                'source' => [...$source, 'گزارش‌ها' => 'eventName با مقایسه، و فهرست رویدادهای کلیدی از Admin API (keyEvents).'],
                'fields' => [
                    self::field('رویداد', 'eventName', 'dimension', 'نام رویداد در GA4.'),
                    self::field('تعداد', 'eventCount', 'runReport metric', 'بارهای دریافت.'),
                    self::field('کاربر', 'totalUsers', 'runReport metric', 'کاربرانی که آن رویداد را داشتند.'),
                    self::field('برای هر کاربر', 'eventCountPerUser', 'runReport metric', 'میانگین بار برای هر کاربر.'),
                    self::field('منشأ', 'origin', 'پنل (AnalyticsSiteEvents)', 'site = از کد هوتانا، automatic = خود GA4، other = ناشناخته.'),
                    self::field('کلیدی', 'keyEvents', 'Admin API', 'آیا در GA4 تبدیل حساب می‌شود.'),
                ],
                'usage' => [
                    'پس از تغییر GTM' => 'بعد از هر انتشار در GTM، «به‌روزرسانی از گوگل» بزنید و ستون‌های قرمز «رویدادهای سایت هوتانا» را بررسی کنید.',
                    'پیشنهادها' => 'رویدادهای رسیده را در «پیشنهاد رویدادها» اجراشده علامت بزنید.',
                ],
            ],
            'audience' => [
                'source' => [...$source, 'ابعاد' => 'deviceCategory (با مقایسه)، newVsReturning، city، country، operatingSystem، browser، hour و dayOfWeek.'],
                'fields' => [
                    self::field('دستگاه', 'deviceCategory', 'dimension', 'mobile، desktop یا tablet.'),
                    self::field('تازه یا برگشتی', 'newVsReturning', 'dimension', 'new یا returning.'),
                    self::field('شهر و کشور', 'city / country', 'dimension', 'از نشانی IP، تقریبی.'),
                    self::field('سیستم‌عامل و مرورگر', 'operatingSystem / browser', 'dimension', 'مثل Android و Chrome.'),
                    self::field('ساعت و روز', 'hour / dayOfWeek', 'dimension', 'به وقت پراپرتی؛ dayOfWeek صفر یعنی یکشنبه.'),
                    ...$session,
                ],
                'usage' => [
                    'زمان‌بندی' => 'پیامک‌ها و پست‌ها را کمی پیش از شلوغ‌ترین ساعت بفرستید.',
                ],
            ],
            'behavior' => [
                'source' => [...$source, 'ابعاد' => 'بعدهای سفارشی customEvent:filter_type، customEvent:filter_value، customEvent:item_list_id و customEvent:method (پس از ثبت در GA4)، و searchTerm از view_search_results.'],
                'fields' => [
                    self::field('نوع فیلتر', 'customEvent:filter_type', 'custom dimension', 'brand، tag، attribute، price، in_stock، discount، flash_deal.'),
                    self::field('گزینهٔ فیلتر', 'customEvent:filter_value', 'custom dimension', 'شناسه‌ها یا بازه؛ هرگز متن آزاد.'),
                    self::field('فهرست', 'customEvent:item_list_id', 'custom dimension', 'فهرستی که فیلتر شد.'),
                    self::field('روش', 'customEvent:method', 'custom dimension', 'whatsapp، telegram یا sms.'),
                    self::field('عبارت جستجو', 'searchTerm', 'dimension', 'از پارامتر q نشانی جستجو (Enhanced measurement).'),
                ],
                'usage' => [
                    'ثبت ابعاد' => 'اگر «تحلیل» می‌گوید بعد سفارشی ثبت نشده، در GA4 ← Admin ← Data display ← Custom definitions هر کدام را با Scope: Event بسازید.',
                    'فیلترها' => 'فیلترهای پرکاربرد را در موبایل جلوتر بگذارید و فیلترهای بی‌استفاده را بررسی کنید.',
                ],
            ],
        };
    }

    /**
     * «کانتینر زنده»: the panel's own reads of the GTM container.
     *
     * @return DataSource
     */
    public static function tagManager(): array
    {
        return [
            'source' => [
                'سرور' => 'خود سرور اصلی هوتانا (همین پنل)، فقط خواندن از GTM.',
                'منبع' => 'Tag Manager API v2 (tagmanager.googleapis.com)، کانتینر GTM-MSTTDHZP: workspaces (tags، triggers، variables، built_in_variables، status)، versions:live و version_headers؛ با حساب سرویس سرچ کنسول. شمار رسیده‌ها از آخرین اسنپ‌شات ۲۸ روزهٔ GA4.',
                'به‌روزرسانی' => 'کار صف BuildTagManagerSnapshot هر شب ساعت ۰۰:۱۵، هر بار که مهارتی از بازاریابی اجرا شود، یا دکمهٔ «به‌روزرسانی از گوگل». در جدول tag_manager_snapshots ذخیره می‌شود. این صفحه هیچ‌چیز را در GTM تغییر نمی‌دهد.',
            ],
            'fields' => [
                self::field('تگ', 'tag: name, type (googtag، gaawe، html), firingTriggerId, paused', 'Tag Manager API', 'کاری که GTM انجام می‌دهد و تریگرهایش.'),
                self::field('نام رویداد تگ', 'parameter eventName', 'gaawe', 'نامی که به GA4 فرستاده می‌شود؛ {{Event}} یعنی همان نام رویداد سایت.'),
                self::field('دادهٔ فروشگاهی', 'parameter sendEcommerceData', 'gaawe', 'روشن یعنی محصول‌ها و مبلغ از بلوک ecommerce فرستاده می‌شود.'),
                self::field('تریگر', 'trigger: name, type, customEventFilter (equals، matchRegex)', 'Tag Manager API', 'کی تگ اجرا شود.'),
                self::field('متغیر', 'variable: name, type (v = Data Layer), parameter name', 'Tag Manager API', 'کلیدی که از dataLayer خوانده می‌شود.'),
                self::field('نسخهٔ منتشرشده', 'versions:live → containerVersionId, name', 'Tag Manager API', 'آنچه بازدیدکننده‌ها الان می‌گیرند.'),
                self::field('تغییر منتشرنشده', 'workspaces.getStatus → workspaceChange', 'Tag Manager API', 'تغییرهای فضای کاری که هنوز منتشر نشده‌اند.'),
                self::field('رسیده به GA4', 'eventCount (28 روز)', 'اسنپ‌شات GA4', 'چند بار آن رویداد به GA4 رسید.'),
            ],
            'usage' => [
                'پس از هر انتشار' => 'بعد از Publish در GTM، «به‌روزرسانی از گوگل» بزنید و پوشش رویدادها را نگاه کنید؛ رویداد قرمز تگ ندارد.',
                'بازگشت' => 'اگر نسخهٔ تازه مشکل داشت، در GTM ← Versions نسخهٔ قبلی را دوباره منتشر کنید.',
            ],
        ];
    }

    /**
     * A marketing skill's page: the run the skill saved through the MCP server.
     *
     * @return DataSource
     */
    public static function skill(MarketingSkill $skill): array
    {
        [$sources, $fields, $usage] = self::aboutSkill($skill);

        return [
            'source' => [
                'سرور' => self::MCP_SERVER,
                'منبع‌ها' => $sources,
                'به‌روزرسانی' => 'فقط وقتی مهارت اجرا شود: در Claude Code بنویسید /'.$skill->value.' (یا همه با /hutana-marketing-pipeline). صفحه آخرین اجرا را نشان می‌دهد؛ اجراهای قبلی در «اجراهای قبلی» می‌مانند.',
            ],
            'fields' => $fields,
            'usage' => $usage,
        ];
    }

    /**
     * @return DataSource
     */
    public static function analyses(): array
    {
        return [
            'source' => [
                'سرور' => 'سرور اصلی هوتانا، جدول marketing_analyses.',
                'چه کسی می‌نویسد' => 'هر مهارت بازاریابی در پایان اجرا با ابزار marketing_save_analysis سرور MCP به نام hutana-seo؛ پنل فقط نمایش می‌دهد.',
            ],
            'fields' => [
                self::field('مهارت', 'skill', 'marketing_analyses', 'نام پوشهٔ مهارت، مثل analytics-attribution-cro.'),
                self::field('اجرای کامل', 'run_key', 'marketing_analyses', 'برچسب مشترک اجراهای یک /hutana-marketing-pipeline.'),
                self::field('یافته', 'findings_count', 'marketing_analyses', 'تعداد یافته‌های اجرا.'),
                self::field('منبع ناموجود', 'gaps', 'marketing_analyses', 'منبع‌هایی که در آن اجرا وصل نبودند و دلیلش.'),
                self::field('زمان اجرا', 'created_at', 'marketing_analyses', 'زمان ذخیرهٔ اجرا (UTC ذخیره، به وقت ایران نمایش).'),
            ],
            'usage' => [
                'تاریخچه' => 'برای دیدن اینکه یک عدد در اجراهای پیاپی بهتر شده یا نه، اجرای قدیمی را باز کنید و کنار اجرای تازه بگذارید.',
                'کامل بودن' => 'اگر «منبع ناموجود» دارد، نتیجهٔ آن بخش‌ها را با احتیاط بخوانید یا منبع را وصل کنید.',
            ],
        ];
    }

    /**
     * @return DataSource
     */
    public static function suggestions(): array
    {
        return [
            'source' => [
                'سرور' => 'سرور اصلی هوتانا، جدول marketing_suggestions و تاریخچهٔ وضعیت در marketing_suggestion_events.',
                'چه کسی می‌نویسد' => 'مهارت‌های بازاریابی (نام هر کدام در ستون «مهارت») با ابزار marketing_save_suggestions؛ تغییر وضعیت با marketing_update_suggestion_status (فقط با «بله»ی شما در گفت‌وگو) یا دکمه‌های همین صفحه.',
            ],
            'fields' => [
                self::field('مهارت', 'skill', 'marketing_analyses', 'نام دقیق مهارتی که پیشنهاد را داده (از اجرای marketing_analysis_id)، مثل hutana-landing-pages.'),
                self::field('شماره', 'id', 'marketing_suggestions', 'شمارهٔ پیشنهاد که به مهارت اجراکننده داده می‌شود.'),
                self::field('اجرا با', 'fixer', 'marketing_suggestions', 'hutana-seo-optimize، hutana-tags، hutana-search-synonyms، hutana-guide-content، hutana-analytics-events، hutana-tag-manager، product-ux-codebase-growth یا manual.'),
                self::field('مسئول', 'assigned_admin_id', 'marketing_suggestions → admin_users', 'مدیری که پیگیر پیشنهاد است؛ با marketing_assign_suggestions یا «تعیین مسئول».'),
                self::field('حوزه', 'area', 'marketing_suggestions', 'search، landing_pages، technical، content، analytics، conversion، … .'),
                self::field('نوع', 'type', 'marketing_suggestions', 'مثل title_rewrite، internal_links، cro_test.'),
                self::field('اولویت', 'priority', 'marketing_suggestions', '۱ اول، ۳ آخر.'),
                self::field('اثر / زحمت', 'impact / effort', 'marketing_suggestions', 'high، medium یا low.'),
                self::field('صفحه و کلیدواژه', 'target_path, main_keyword', 'marketing_suggestions', 'صفحه‌ای که باید تغییر کند و کلمهٔ اصلی آن.'),
                self::field('اکنون / پیشنهاد', 'before_text / after_text', 'marketing_suggestions', 'متن فعلی و متن پیشنهادی برای بازنویسی‌ها.'),
                self::field('وضعیت', 'status', 'marketing_suggestions', 'proposed، approved، applied یا dismissed.'),
            ],
            'usage' => [
                'هفتگی' => 'پیشنهادهای اولویت ۱ با اثر زیاد و زحمت کم را تأیید و همان هفته انجام دهید، بعد «اجراشده» بزنید تا اجرای بعدی نتیجه را بسنجد.',
            ],
        ];
    }

    /**
     * @return DataSource
     */
    public static function analyticsEvents(): array
    {
        return [
            'source' => [
                'سرور' => 'سرور اصلی هوتانا، جدول analytics_event_proposals و تاریخچهٔ وضعیت در analytics_event_proposal_events.',
                'چه کسی می‌نویسد' => 'مهارت /hutana-analytics-events با ابزار analytics_stage_event_proposals پس از «بله»ی شما؛ تغییر وضعیت با analytics_update_event_proposal_status یا دکمه‌های همین صفحه.',
                'مقصد رویدادها' => 'رویداد تأییدشده در کد سایت ساخته می‌شود و به GA4 (استریم G-QKEX48M80L) فرستاده می‌شود؛ رسیدنش با ga4_realtime بررسی می‌شود.',
            ],
            'fields' => [
                self::field('رویداد', 'event_name', 'GA4 recommended events', 'نام رویداد در GA4، مثل view_item، add_to_cart، purchase.'),
                self::field('مرحله', 'stage', 'analytics_event_proposals', 'setup، discovery، product، cart، checkout، purchase، account، engagement.'),
                self::field('پارامترها', 'parameters', 'GA4 event parameters', 'مثل currency، value، items، transaction_id؛ مبلغ‌ها تومان با برچسب USD.'),
                self::field('رویداد کلیدی', 'is_key_event', 'GA4 Admin → Key events', 'آیا در GA4 تبدیل حساب شود (معمولاً فقط purchase).'),
                self::field('فایل و صفحه', 'source_file, target_path', 'analytics_event_proposals', 'جایی در کد که رویداد از آن فرستاده می‌شود و صفحه‌اش.'),
            ],
            'usage' => [
                'تأیید' => 'رویدادهای مرحلهٔ «خرید» و «سبد» را اول تأیید کنید؛ بدون آن‌ها قیف خرید و درآمد در GA4 خالی می‌ماند.',
                'پس از انتشار' => 'بعد از انتشار، از Claude بخواهید با ga4_realtime ببیند رویداد می‌رسد، بعد «اجراشده» بزنید.',
            ],
        ];
    }

    /**
     * @return DataSource
     */
    public static function gtmChanges(): array
    {
        return [
            'source' => [
                'سرور' => 'سرور اصلی هوتانا، جدول gtm_change_proposals و تاریخچهٔ وضعیت در gtm_change_proposal_events.',
                'چه کسی می‌نویسد' => 'مهارت /hutana-tag-manager با ابزار gtm_stage_changes پس از «بله»ی شما؛ وضعیت با gtm_update_change_status یا دکمه‌های همین صفحه.',
                'مقصد' => 'Tag Manager API v2 (tagmanager.googleapis.com)، کانتینر GTM-MSTTDHZP، با حساب سرویس سرچ کنسول که روی کانتینر دسترسی Publish دارد. ساختن با gtm_apply_changes و انتشار با gtm_publish، هر کدام فقط با تأیید شما؛ هر تماس در «گزارش سرویس‌های بیرونی» ثبت می‌شود.',
            ],
            'fields' => [
                self::field('نوع', 'kind', 'gtm_change_proposals', 'built_in_variable، variable، trigger یا tag؛ به همین ترتیب ساخته می‌شوند.'),
                self::field('نام', 'name', 'GTM entity name', 'مثل GA4 - Event - ecommerce یا CE - add_to_cart.'),
                self::field('تنظیمات', 'resource (type, parameter, customEventFilter)', 'Tag Manager API v2', 'googtag = Google tag، gaawe = رویداد GA4، customEvent = تریگر رویداد سفارشی، v = متغیر dataLayer.'),
                self::field('تریگر تگ', 'firing_triggers → firingTriggerId', 'Tag Manager API v2', 'نام تریگرها؛ هنگام ساختن به شناسهٔ GTM تبدیل می‌شوند (Initialization - All Pages = 2147479573).'),
                self::field('شناسه در GTM', 'gtm_id (tagId, triggerId, variableId)', 'Tag Manager API v2', 'شناسه‌ای که GTM پس از ساختن برگرداند.'),
                self::field('نسخهٔ منتشرشده', 'containerVersionId', 'workspaces.create_version + versions.publish', 'نسخه‌ای که با انتشار زنده شد.'),
            ],
            'usage' => [
                'ترتیب' => 'همهٔ تغییرهای یک اجرا را با هم تأیید و اعمال کنید تا تگ‌ها تریگرهایشان را پیدا کنند؛ بعد Preview و در آخر انتشار.',
                'بازگشت' => 'اگر نسخه‌ای مشکل داشت، در GTM → Versions نسخهٔ قبلی را دوباره منتشر کنید.',
            ],
        ];
    }

    /**
     * @return Field
     */
    private static function field(string $label, string $name, string $origin, string $meaning): array
    {
        return ['label' => $label, 'name' => $name, 'origin' => $origin, 'meaning' => $meaning];
    }

    /**
     * The skill's sources, its figures with their technical names, and how to use them.
     *
     * @return array{0: string, 1: list<Field>, 2: array<string, string>}
     */
    private static function aboutSkill(MarketingSkill $skill): array
    {
        return match ($skill) {
            MarketingSkill::GoogleStackDataGatherer => [
                'ابزارهای gsc_query_performance، gsc_compare_periods، gsc_inspect_url، gsc_list_sitemaps ('.self::GSC_API.') و ga4_run_report، ga4_list_events، ga4_realtime ('.self::GA4_API.') و gtm_get_container (Tag Manager API v2).',
                [
                    self::field('کلیک، نمایش، CTR، جایگاه', 'clicks, impressions, ctr, position', 'Search Console API · searchAnalytics.query', 'عملکرد در نتایج گوگل.'),
                    self::field('وضعیت ایندکس', 'coverageState, verdict, googleCanonical', 'Search Console API · urlInspection', 'آیا صفحه در گوگل ثبت است.'),
                    self::field('کاربر و جلسه', 'totalUsers, sessions', 'GA4 Data API · runReport', 'تعداد افراد و بازدیدها در سایت.'),
                    self::field('نرخ تعامل', 'engagementRate', 'GA4 Data API · runReport', 'engagedSessions ÷ sessions؛ جلسه‌ای که بیش از ۱۰ ثانیه، با بیش از یک صفحه یا یک رویداد کلیدی بوده.'),
                    self::field('خرید و درآمد', 'ecommercePurchases, purchaseRevenue', 'GA4 Data API · runReport', 'تعداد خرید و مبلغ (تومان با برچسب USD).'),
                    self::field('کانال', 'sessionDefaultChannelGroup', 'GA4 dimension', 'Organic Search، Direct، Referral، Organic Social و … .'),
                    self::field('رویدادها', 'eventName, eventCount', 'GA4 Data API · runReport', 'رویدادهایی که GA4 دریافت کرده.'),
                ],
                [
                    'تطبیق' => 'کلیک‌های سرچ کنسول را با جلسه‌های Organic Search در GA4 مقایسه کنید؛ فاصلهٔ زیاد یعنی تگ GA4 روی بعضی صفحه‌ها نیست یا بازدیدکننده‌ها گوگل را مسدود دارند.',
                    'پایه' => 'این صفحه دادهٔ خام است؛ برای تحلیل به «آنالیتیکس و نرخ تبدیل» و «راهبرد سئو» بروید.',
                ],
            ],
            MarketingSkill::AppDbDataGatherer => [
                'کد سایت (مسیرها، قالب‌ها، گراف graphify) و پایگاه دادهٔ MySQL فقط با SELECT و فقط جمع‌ها: محصول‌ها، موجودی، سفارش‌ها، سبد و خرید دوباره. هیچ اطلاعات شخصی مشتری خوانده نمی‌شود.',
                [
                    self::field('محصول فعال و ناموجود', 'products.is_active, product_variants.stock_status', 'MySQL', 'محصول‌های قابل فروش و تمام‌شده.'),
                    self::field('سفارش تکمیل‌شده', 'orders.status, orders.payment_status = paid', 'MySQL', 'سفارش‌های پرداخت‌شده در بازه.'),
                    self::field('میانگین سبد', 'AOV = SUM(orders.total) ÷ COUNT(orders)', 'MySQL، تومان', 'میانگین مبلغ هر سفارش.'),
                    self::field('خرید دوباره', 'repeat rate', 'MySQL', 'سهم مشتری‌هایی که بیش از یک سفارش داشته‌اند.'),
                    self::field('مسیرها و سئو', 'routes, <x-seo::head>, schema', 'codebase', 'صفحه‌ها، عنوان و توضیح، canonical و داده‌های ساختاریافته.'),
                    self::field('رویدادهای ردیابی', 'tracking_events', 'codebase', 'رویدادهایی که سایت امروز می‌فرستد و فایلشان.'),
                ],
                [
                    'واقعیت' => 'عددهای فروش اینجا از پایگاه داده‌اند و از GA4 دقیق‌ترند؛ برای حسابداری و مقایسه با GA4 به آن تکیه کنید.',
                    'آمادگی کاتالوگ' => 'جدول «کمبودهای SKU» را برای کامل کردن عکس، توضیح و شناسهٔ محصول‌ها به تیم محتوا بدهید.',
                ],
            ],
            MarketingSkill::GoogleTrends => [
                'سایت Google Trends (trends.google.com، ایران، فارسی) در مرورگر Chrome شما، یا خروجی CSV که خودتان دانلود می‌کنید. گوگل برای Trends رابط برنامه‌نویسی عمومی ندارد.',
                [
                    self::field('علاقه در زمان', 'Interest over time', 'Google Trends', 'عدد ۰ تا ۱۰۰ نسبت به اوج همان دوره؛ تعداد واقعی جستجو نیست.'),
                    self::field('عبارت‌های مرتبط برتر', 'Related queries · Top', 'Google Trends', 'پرجستجوترین عبارت‌های کنار عبارت اصلی.'),
                    self::field('عبارت‌های رو به رشد', 'Related queries · Rising', 'Google Trends', 'بیشترین رشد؛ Breakout یعنی بیش از ۵۰۰۰٪.'),
                    self::field('استان‌ها', 'Interest by subregion', 'Google Trends', 'علاقهٔ نسبی هر استان.'),
                    self::field('مقایسه', 'Compare', 'Google Trends', 'دو املا یا دو برند کنار هم.'),
                ],
                [
                    'زمان‌بندی' => 'صفحه‌ها و کالکشن‌های فصلی را چند هفته پیش از اوج در «تقویم فصلی» آماده کنید.',
                    'واژه' => 'املای پرجستجوتر را در عنوان و متن بیاورید و املای دیگر را مترادف جستجو کنید (/hutana-search-synonyms).',
                ],
            ],
            MarketingSkill::AiVisibility => [
                'پرسیدن از ChatGPT، Perplexity، Gemini و جستجوی گوگل در Chrome شما (فقط پرسیدن) و جستجوی وب؛ گزارش دسترسی nginx سرور اصلی (/var/log/nginx/access.log، فقط خواندن از راه SSH) برای بازدید ربات‌ها؛ /llms.txt و /robots.txt؛ ممیزی داده‌های ساختاریافته (seo_audit_catalog_commerce_and_schema) و سرچ کنسول ('.self::GSC_API.') برای پرسش‌ها.',
                [
                    self::field('اشاره به هوتانا', 'mentioned', 'پاسخ هر ابزار', 'آیا پاسخ نام هوتانا را آورده.'),
                    self::field('لینک به هوتانا', 'linked URL, source position', 'منبع‌های پاسخ', 'کدام صفحهٔ هوتانا به‌عنوان منبع آمده و چندم.'),
                    self::field('رقیبان', 'competitors', 'پاسخ هر ابزار', 'فروشگاه‌هایی که به جای هوتانا پیشنهاد شدند.'),
                    self::field('بازدید ربات‌ها', 'OAI-SearchBot, GPTBot, PerplexityBot, ClaudeBot, bingbot', 'nginx access.log (user agent)', 'ربات‌های جستجو و آموزش هوش مصنوعی و صفحه‌هایی که خواندند.'),
                    self::field('نقشهٔ فروشگاه', '/llms.txt', 'سایت', 'فهرست دسته‌ها، برندها، برچسب‌ها و صفحه‌ها برای عامل‌های هوش مصنوعی.'),
                    self::field('دادهٔ محصول و سازمان', 'Product, Organization (schema.org)', 'JSON-LD صفحه‌ها', 'آنچه پاسخ‌ها از قیمت، موجودی و معرفی هوتانا نقل می‌کنند.'),
                ],
                [
                    'نمونه است نه رتبه' => 'پاسخ‌ها با حساب، زمان و جمله‌بندی فرق می‌کنند؛ روند را در اجراهای پیاپی مقایسه کنید، نه یک پاسخ را.',
                    'اولویت' => 'اول پرسش‌هایی که رقیب نام برده شده و هوتانا نه، بعد اطلاعات اشتباه دربارهٔ هوتانا، بعد صفحه‌هایی که ربات‌ها نمی‌خوانند.',
                ],
            ],
            MarketingSkill::EcommerceSeo => [
                'ممیزی‌های سرور MCP (seo_audit_catalog_commerce_and_schema، seo_run_automated_seo_scan، seo_audit_canonicals_and_indexability، seo_audit_robots_and_crawl، seo_audit_core_web_vitals_and_images)، کاتالوگ (catalog_list_products، seo_get_entity_snapshot)، سرچ کنسول ('.self::GSC_API.') و دادهٔ کالاهای GA4 ('.self::GA4_API.')، و کد فهرست‌ها (ProductListing).',
                [
                    self::field('دادهٔ محصول', 'Product: name, image, brand, sku, gtin, offers.price, offers.priceCurrency, offers.availability', 'schema.org JSON-LD · seo_audit_catalog_commerce_and_schema', 'آنچه گوگل برای نمایش قیمت و موجودی می‌خواند.'),
                    self::field('ارسال و مرجوعی', 'shippingDetails, hasMerchantReturnPolicy', 'schema.org Offer', 'شرایط ارسال و بازگشت در نتایج گوگل.'),
                    self::field('مسیر صفحه', 'BreadcrumbList', 'schema.org JSON-LD', 'دسته و زیردستهٔ محصول در نتایج.'),
                    self::field('نشانی اصلی', 'canonical, meta robots', 'seo_audit_canonicals_and_indexability', 'فیلتر و مرتب‌سازی نباید صفحهٔ جدا در گوگل بسازد.'),
                    self::field('عملکرد صفحه‌ها', 'clicks, impressions, ctr, position (page)', 'Search Console API · searchAnalytics.query', 'جستجوی صفحه‌های محصول و فهرست‌ها.'),
                    self::field('دیده و خریده‌شدن کالا', 'itemsViewed, itemsPurchased, cartToViewRate', 'GA4 Data API · runReport', 'محصول‌هایی که دیده می‌شوند ولی فروش نمی‌روند.'),
                ],
                [
                    'اولویت' => 'اول محصول‌ها و فهرست‌های پرنمایش در سرچ کنسول، بعد پوشش دادهٔ محصول، بعد فهرست‌های بی‌متن.',
                    'اعمال' => 'متن‌ها با /hutana-seo-optimize (ثبت، تأیید شما، اعمال)؛ داده‌ها در فرم محصول؛ کد با برنامه‌نویس.',
                ],
            ],
            MarketingSkill::SearchSeoStrategist => [
                'ابزارهای سرچ کنسول (seo_find_striking_distance، seo_find_ctr_anomalies، seo_detect_content_decay، seo_detect_query_cannibalization، gsc_*؛ '.self::GSC_API.')، ممیزی‌های سایت (seo_run_automated_seo_scan و seo_audit_*)، کاتالوگ (catalog_list_*) و جستجوی وب.',
                [
                    self::field('نزدیک صفحهٔ اول', 'position 4–20', 'Search Console API', 'عبارت‌هایی که با کمی کار به بالای نتایج می‌رسند.'),
                    self::field('نشت CTR', 'ctr vs expected', 'Search Console API', 'صفحه‌هایی که برای جایگاهشان کم کلیک می‌گیرند.'),
                    self::field('کلمهٔ اصلی صفحه', 'main_keyword', 'run dataset', 'یک کلمهٔ اصلی و چند کلمهٔ کمکی برای هر صفحه.'),
                    self::field('مشکلات فنی', 'issue codes', 'seo_run_automated_seo_scan', 'عنوان، توضیح، canonical، schema و لینک‌های خراب.'),
                    self::field('شکاف برچسب', 'tag_gaps', 'catalog_list_tags + Search Console', 'نیاز یا ترکیبی که جستجو دارد ولی برچسب ندارد.'),
                    self::field('schema محصول', 'Product · offers, brand, gtin13', 'seo_audit_catalog_commerce_and_schema', 'قیمت، موجودی، برند و شناسهٔ محصول که گوگل در نتایج نشان می‌دهد.'),
                ],
                [
                    'بازنویسی' => 'پیشنهادهای عنوان و توضیح را در فرم همان صفحه در پنل اعمال کنید.',
                    'برچسب' => 'شکاف‌های برچسب را با /hutana-tags پیشنهاد و پس از تأیید بسازید.',
                    'schema' => 'محصولات بدون GTIN، برند یا تصویر را در فرم محصول کامل کنید.',
                ],
            ],
            MarketingSkill::AnalyticsAttributionCro => [
                'همهٔ ابزارهای گوگل آنالیتیکس سرور MCP: ga4_run_report، ga4_funnel، ga4_list_events و ga4_realtime ('.self::GA4_API.')، به‌علاوهٔ کلیک‌های سرچ کنسول و سفارش‌های پایگاه داده برای تطبیق. مبلغ‌ها تومان‌اند با برچسب USD.',
                [
                    self::field('کاربران', 'totalUsers', 'GA4 · runReport', 'افراد یکتا در بازه.'),
                    self::field('جلسه‌ها', 'sessions', 'GA4 · runReport', 'تعداد بازدیدها.'),
                    self::field('نرخ تعامل', 'engagementRate', 'GA4 · runReport', 'engagedSessions ÷ sessions.'),
                    self::field('نرخ تبدیل', 'sessionKeyEventRate', 'GA4 · runReport', 'سهم جلسه‌هایی که یک رویداد کلیدی (مثل purchase) داشتند.'),
                    self::field('خرید', 'ecommercePurchases', 'GA4 · runReport', 'تعداد رویدادهای purchase.'),
                    self::field('درآمد', 'purchaseRevenue', 'GA4 · runReport', 'جمع مبلغ خریدها (تومان).'),
                    self::field('میانگین سفارش', 'averagePurchaseRevenue', 'GA4 · runReport', 'purchaseRevenue ÷ ecommercePurchases.'),
                    self::field('افزودن به سبد', 'addToCarts', 'GA4 · runReport', 'تعداد رویدادهای add_to_cart.'),
                    self::field('کانال و منبع', 'sessionDefaultChannelGroup, sessionSourceMedium', 'GA4 dimension', 'کانال گوگل و منبع/رسانه، مثل google / organic.'),
                    self::field('صفحهٔ ورود', 'landingPage', 'GA4 dimension', 'اولین صفحهٔ هر جلسه.'),
                    self::field('دستگاه و نوع بازدیدکننده', 'deviceCategory, newVsReturning', 'GA4 dimension', 'mobile، desktop، tablet؛ new یا returning.'),
                    self::field('محصول', 'itemName, itemBrand, itemsViewed, itemsAddedToCart, itemsPurchased, itemRevenue, cartToViewRate', 'GA4 · runReport', 'دیده‌شدن، افزوده‌شدن، خریده‌شدن و درآمد هر محصول.'),
                    self::field('جستجوی سایت', 'searchTerm', 'GA4 dimension (view_search_results)', 'آنچه در جعبهٔ جستجوی هوتانا نوشته شد.'),
                    self::field('قیف خرید', 'view_item → add_to_cart → begin_checkout → add_shipping_info → add_payment_info → purchase', 'ga4_funnel (totalUsers per eventName)', 'کاربران هر مرحله و سهم ادامه‌دهنده‌ها (of_previous).'),
                    self::field('رویدادها و رویداد کلیدی', 'eventName, eventCount, keyEvents', 'GA4 · runReport + Admin API keyEvents', 'آنچه سایت می‌فرستد و آنچه تبدیل حساب می‌شود.'),
                ],
                [
                    'قیف' => 'بزرگ‌ترین افت قیف (کمترین of_previous) را پیدا کنید و همان مرحله را بهتر کنید؛ مثلاً افت سبد به تسویه یعنی هزینهٔ ارسال یا ورود.',
                    'کانال' => 'کانالی با جلسهٔ زیاد و نرخ تبدیل کم را با صفحهٔ ورودش بررسی کنید.',
                    'محصول' => 'محصولی که زیاد دیده و کم خریده می‌شود: قیمت، عکس، موجودی و توضیح را بررسی کنید.',
                ],
            ],
            MarketingSkill::ProfitUnitEconomics => [
                'پایگاه داده (سفارش‌ها، قیمت فروش و خرید، موجودی؛ فقط جمع‌ها) و اجراهای همین دورِ GA4 و تبلیغات. بدون دادهٔ هزینه، سودها برآورد علامت می‌خورند.',
                [
                    self::field('حاشیهٔ سود', 'gross margin = (price − unit_cost) ÷ price', 'MySQL · order_items', 'سهم سود از هر فروش.'),
                    self::field('سود هر سفارش', 'contribution margin', 'MySQL', 'سود پس از ارسال و تخفیف.'),
                    self::field('حد هزینهٔ سودآور', 'break-even CPA = AOV × margin', 'محاسبه', 'بیشترین هزینهٔ جذب یک سفارش که هنوز سود دارد.'),
                    self::field('روزهای موجودی', 'days of cover', 'MySQL', 'موجودی ÷ فروش روزانه.'),
                ],
                ['سرمایه‌گذاری' => 'تبلیغ و صفحهٔ اول را به دسته‌های پرسود بدهید و کارهای کم‌سود را کنار بگذارید.'],
            ],
            MarketingSkill::PageSpeed => [
                'Chrome UX Report API (chromeuxreport.googleapis.com: records:queryRecord و records:queryHistoryRecord) برای دادهٔ کاربران واقعی Chrome، و PageSpeed Insights API (pagespeedonline v5: runPagespeed، Lighthouse) برای آزمون آزمایشگاهی، با کلید PAGESPEED_API_KEY؛ فقط صفحه‌های hutana.ir؛ و کد سایت برای پیدا کردن فایل هر علت.',
                [
                    self::field('LCP', 'largest_contentful_paint (p75)', 'CrUX API', 'زمان نمایش بزرگ‌ترین بخش صفحه؛ خوب ≤ ۲٫۵ ثانیه.'),
                    self::field('INP', 'interaction_to_next_paint (p75)', 'CrUX API', 'زمان پاسخ صفحه به لمس یا کلیک؛ خوب ≤ ۲۰۰ میلی‌ثانیه.'),
                    self::field('CLS', 'cumulative_layout_shift (p75)', 'CrUX API', 'جابه‌جا شدن بخش‌های صفحه هنگام بارگذاری؛ خوب ≤ ۰٫۱.'),
                    self::field('TTFB و FCP', 'experimental_time_to_first_byte, first_contentful_paint', 'CrUX API', 'زمان پاسخ سرور و اولین نمایش محتوا.'),
                    self::field('روند هفتگی', 'percentilesTimeseries.p75s, collectionPeriods', 'CrUX History API', 'هر هفته، ۲۸ روز پیش از آن.'),
                    self::field('امتیاز Lighthouse', 'lighthouseResult.categories.performance.score', 'PageSpeed Insights API', '۰ تا ۱۰۰ در یک بار بارگذاری شبیه‌سازی‌شده.'),
                    self::field('فرصت‌ها', 'audits[*].details.overallSavingsMs', 'PageSpeed Insights API', 'چیزهایی که صفحه را کند می‌کنند و صرفه‌جویی تخمینی هر کدام.'),
                ],
                [
                    'اولویت' => 'اول نوع صفحه‌هایی که برای کاربران واقعی موبایل «ضعیف» هستند (خانه، محصول، دسته)، بعد بزرگ‌ترین صرفه‌جویی‌های Lighthouse.',
                    'سنجش' => 'پس از هر تغییر، روند هفتگی را چند هفته دنبال کنید؛ امتیاز Lighthouse بین اجراها نوسان دارد.',
                ],
            ],
            MarketingSkill::ProductUxCodebaseGrowth => [
                'کد سایت (مسیرها، قالب‌ها، فیلترها، schema) و ممیزی‌های سرور MCP (seo_audit_core_web_vitals_and_images، seo_audit_onpage_and_links، seo_audit_canonicals_and_indexability، seo_audit_catalog_commerce_and_schema).',
                [
                    self::field('بهداشت نشانی', 'url_hygiene', 'codebase', 'پارامترها، فیلترها و صفحه‌بندی که خزش را هدر می‌دهند.'),
                    self::field('رندر و schema', 'Product, BreadcrumbList, Organization', 'seo_audit_catalog_commerce_and_schema', 'داده‌های ساختاریافتهٔ هر نوع صفحه.'),
                    self::field('سرعت', 'LCP image, width/height, lazy loading', 'seo_audit_core_web_vitals_and_images', 'مشکلات تصویر که سرعت را کم می‌کنند.'),
                    self::field('اصطکاک خرید', 'ux_friction', 'codebase', 'مرحله‌هایی از مسیر خرید که کار را سخت می‌کنند، با فایلشان.'),
                ],
                ['کد' => 'پیشنهادهای تأییدشده را به برنامه‌نویس بدهید یا از Claude Code بخواهید پیاده کند.'],
            ],
            MarketingSkill::Categories => [
                'درخت دسته‌ها و محصولات (catalog_list_categories، catalog_list_products، catalog_list_category_moves)، متن سئوی دسته‌ها (seo_get_entity_snapshot)، سرچ کنسول (seo_map_keywords_to_urls، seo_detect_query_cannibalization؛ '.self::GSC_API.')، GA4 (فهرست‌های دسته؛ '.self::GA4_API.') و روندهای گوگل.',
                [
                    self::field('محصول برای فروش', 'products_for_sale', 'catalog_list_categories', 'چند محصول موجود این دسته یا زیردسته را دستهٔ اصلی خود دارند؛ کمتر از ۸ یعنی صفحهٔ کم‌محتوا.'),
                    self::field('محصول جابه‌جا', 'primary_subcategory_id', 'catalog_list_products', 'محصولی که زیردستهٔ اصلی‌اش با نوع محصول جور نیست.'),
                    self::field('صاحب عبارت', 'query, page, impressions', 'Search Console API · searchAnalytics.query', 'کدام صفحه برای عبارتی مثل «ضد آفتاب» نمایش می‌گیرد و کدام باید بگیرد.'),
                    self::field('رقابت صفحه‌ها', 'cannibalization', 'seo_detect_query_cannibalization', 'دسته، برند یا برچسبی که برای یک عبارت با هم رقابت می‌کنند.'),
                    self::field('فروش فهرست', 'view_item_list → purchase (item_list_id)', 'GA4 · runReport', 'از دیدن فهرست دسته تا خرید.'),
                ],
                [
                    'اولویت' => 'اول عبارت‌های پرنمایش با صفحه‌های رقیب و محصول‌های جابه‌جا در فهرست‌های بزرگ، بعد زیردسته‌های خالی یا تقاضای بی‌صفحه، بعد نام، نامک و متن سئو.',
                    'نامک' => 'تغییر نامک یا ادغام نشانی را عوض می‌کند (با تغییرمسیر ۳۰۱)؛ فقط وقتی سودش روشن است.',
                ],
            ],
            MarketingSkill::InternalLinks => [
                'نقشهٔ لینک‌های داخلی از ممیزی سرور MCP (seo_audit_internal_links: صفحه‌های نقشهٔ سایت که درون برنامه رندر می‌شوند)، seo_audit_sitemap و seo_audit_onpage_and_links، سرچ کنسول (seo_find_striking_distance، seo_map_keywords_to_urls، seo_detect_query_cannibalization؛ '.self::GSC_API.') و متن رکوردها (seo_get_entity_snapshot).',
                [
                    self::field('لینک ورودی', 'inlinks, from', 'seo_audit_internal_links', 'چند صفحه از صفحه‌های رندرشده به این صفحه لینک داده‌اند و کدام‌ها.'),
                    self::field('متن لینک', 'anchors (text, count)', 'seo_audit_internal_links', 'متن‌هایی که با آن به صفحه لینک داده شده.'),
                    self::field('عمق کلیک', 'depth', 'seo_audit_internal_links', 'چند کلیک از صفحهٔ اصلی فاصله دارد؛ بیش از ۳ یعنی دور.'),
                    self::field('لینک قالب', 'template_links', 'seo_audit_internal_links', 'لینک‌های منو و فوتر که در تقریباً همهٔ صفحه‌ها هست.'),
                    self::field('لینک خراب یا تغییرمسیر', 'link_broken, link_to_redirect, link_to_noindex', 'seo_audit_internal_links', 'لینک‌هایی که به صفحهٔ خطا، تغییرمسیر یا noindex می‌روند.'),
                    self::field('نزدیک به صفحهٔ اول', 'position 4–20, impressions', 'Search Console API · searchAnalytics.query', 'صفحه‌هایی که لینک بیشتر بیشترین اثر را رویشان دارد.'),
                ],
                [
                    'اولویت' => 'اول لینک‌های خراب و تغییرمسیر، بعد صفحه‌های پرنمایش نزدیک به صفحهٔ اول با لینک ورودی کم، بعد صفحه‌های یتیم و دور.',
                    'شمارش نمونه است' => 'عددها فقط صفحه‌های رندرشدهٔ همان اجرا را می‌شمارند؛ اجراها را با هم مقایسه کنید.',
                ],
            ],
            MarketingSkill::SearchFilters => [
                'کد فهرست محصول (ProductListing: فیلترها، مرتب‌سازی، noindex و canonical)، ویژگی‌ها و مقدارهایشان در پایگاه دادهٔ اصلی (فقط خواندن)، جستجوهای بی‌نتیجه (search_list_synonym_material)، کاتالوگ (catalog_list_*)، ممیزی‌ها (seo_audit_canonicals_and_indexability)، سرچ کنسول ('.self::GSC_API.') و GA4 ('.self::GA4_API.').',
                [
                    self::field('استفاده از فیلتر', 'filter_list (filter_type, item_list_id)', 'GA4 · runReport', 'کدام فیلتر در کدام فهرست بیشتر استفاده می‌شود.'),
                    self::field('پوشش ویژگی', 'attributes.is_filterable, attribute_values', 'پایگاه داده', 'چه سهمی از محصولات موجود مقدار این ویژگی را دارند.'),
                    self::field('جستجوی بی‌نتیجه', 'search_logs.results_count = 0', 'search_list_synonym_material', 'جستجوهایی که هیچ محصولی نشان ندادند (بدون اطلاعات جستجوکننده).'),
                    self::field('نشانی فیلترشده', 'facet_not_noindex, facet_link_crawlable, facet_empty_200', 'seo_audit_canonicals_and_indexability', 'فیلتر یا مرتب‌سازی‌ای که ایندکس‌پذیر است یا لینک قابل خزش دارد.'),
                    self::field('ترکیب با تقاضا', 'query, impressions', 'Search Console API · searchAnalytics.query', 'جستجوهایی مثل «شامپو بدون سولفات» که می‌توانند صفحهٔ فرود خودشان را داشته باشند.'),
                ],
                [
                    'اولویت' => 'اول نشانی‌های فیلترشدهٔ ایندکس‌پذیر و جستجوهای پرتکرار بی‌نتیجه، بعد ترتیب و برچسب فیلترها در فهرست‌های بزرگ، بعد صفحه‌های فرود ترکیبی.',
                    'GA4' => 'تا کانتینر تگ منیجر منتشر نشود، صفر در filter_list یعنی داده نیامده، نه اینکه کسی فیلتر نمی‌کند.',
                ],
            ],
            MarketingSkill::LandingPages => [
                'سرچ کنسول (gsc_query_performance، gsc_compare_periods، seo_map_keywords_to_urls، seo_detect_query_cannibalization و …؛ '.self::GSC_API.')، ممیزی‌ها، کاتالوگ (catalog_list_*) و جستجوی وب دربارهٔ رقبا و تقاضا.',
                [
                    self::field('صفحهٔ فرود', 'page → path, type', 'Search Console API', 'هر صفحه‌ای که از گوگل بازدید می‌گیرد و نوعش.'),
                    self::field('کلمهٔ مالک', 'main query', 'Search Console API · query + page', 'عبارتی که این صفحه باید صاحبش باشد.'),
                    self::field('صفحهٔ اشتباه', 'wrong_owner', 'seo_detect_query_cannibalization', 'وقتی صفحهٔ دیگری برای آن عبارت می‌آید.'),
                    self::field('صفحهٔ تازه', 'new_pages', 'catalog + Search Console + web', 'صفحه‌ای که باید ساخته شود، با محصول‌هایش.'),
                ],
                ['اولویت' => 'اول صفحه‌های موجود را بهتر کنید؛ صفحهٔ تازه فقط برای تقاضایی که صاحبی ندارد.'],
            ],
            MarketingSkill::KeywordStrategy => [
                'سرچ کنسول (gsc_query_performance، gsc_compare_periods، seo_find_striking_distance، seo_map_keywords_to_urls، seo_detect_query_cannibalization؛ '.self::GSC_API.')، اجراهای قبلی راهبرد سئو، روندهای گوگل، سود و صفحات فرود (marketing_get_analysis)، کاتالوگ (catalog_list_*)، صفحهٔ اول نتایج گوگل در مرورگر داخلی (فقط خواندن) و جستجوی وب.',
                [
                    self::field('کلمه و نوع جستجو', 'keyword, intent', 'Search Console + catalog + web', 'خرید، مقایسه یا آموزشی.'),
                    self::field('امتیاز', 'demand, difficulty, intent_score, business_value, opportunity, content_advantage, total', 'محاسبهٔ مهارت', 'هر کدام از ۱ تا ۵؛ جمع وزن‌دار از ۴۵. A یعنی ۳۲ یا بیشتر.'),
                    self::field('نمایش و جایگاه', 'impressions, clicks, position', 'Search Console API · searchAnalytics.query', '۲۸ روز تا سه روز پیش.'),
                    self::field('صفحهٔ صاحب', 'owner page, page type, page status', 'seo_map_keywords_to_urls', 'صفحه‌ای که باید برای این کلمه بیاید و اینکه هست، اصلاح می‌خواهد یا باید ساخته شود.'),
                    self::field('رقبای صفحهٔ اول', 'serp_review', 'نتایج گوگل در مرورگر', 'نوع نتیجه‌های ده‌تای اول و تعداد فروشگاه‌های بزرگ؛ نمونه‌ای از یک مرورگر، نه گزارش رتبه.'),
                    self::field('حرکت کلمه', 'keyword_movement', 'Search Console API · گزارش ماهانه', 'نمایش و جایگاه این ماه در برابر ماه قبل.'),
                ],
                [
                    'اولویت' => 'اول کلمه‌های A که صفحهٔ صاحبشان هست و جایگاه ۴ تا ۲۰ دارند، بعد صفحه‌هایی که باید ساخته شوند.',
                    'عدد حجم' => 'حجم جستجوی فارسی در ابزارهایی مثل Keyword Planner برای ایران دقیق نیست؛ عدد واقعی از سرچ کنسول می‌آید و امتیاز بقیه برآورد است.',
                ],
            ],
            MarketingSkill::GuideContent => [
                'نقشهٔ کلمات کلیدی و اجراهای قبلی راهبرد سئو، روندهای گوگل، دیده‌شدن در هوش مصنوعی و صفحات فرود (marketing_get_analysis)، پرسش‌های سرچ کنسول (gsc_query_performance، seo_map_keywords_to_urls؛ '.self::GSC_API.')، کاتالوگ و صفحه‌های ثابت (catalog_list_*، seo_list_entities)، صفحهٔ اول نتایج گوگل در مرورگر داخلی (فقط خواندن) و منبع‌های معتبر در وب.',
                [
                    self::field('راهنما', 'guide, slug', 'محاسبهٔ مهارت', 'عنوان (H1) و نشانی /pages/… که مدیر صفحه را با آن می‌سازد.'),
                    self::field('کلمهٔ اصلی', 'main_keyword, supporting_keywords', 'نقشهٔ کلمات کلیدی + Search Console', 'پرسشی که راهنما جواب می‌دهد و شکل‌های دیگرش.'),
                    self::field('نمایش و جایگاه', 'impressions, position', 'Search Console API · searchAnalytics.query', '۲۸ روز تا سه روز پیش؛ خالی یعنی هوتانا هنوز برای آن دیده نمی‌شود.'),
                    self::field('صفحهٔ فروش', 'hub, products', 'catalog_list_products', 'دسته، برچسب یا برندی که راهنما به آن لینک می‌دهد و محصول‌های موجودی که معرفی می‌کند.'),
                    self::field('سلامت', 'ymyl', 'محاسبهٔ مهارت', 'راهنمای مکمل، دارو، تجهیزات یا بیماری پوست و مو؛ پیش از انتشار داروساز می‌خواند.'),
                    self::field('وضعیت', 'status', 'محاسبهٔ مهارت', 'پیشنهادشده، صفحهٔ پیش‌نویس آماده، ثبت‌شده یا منتشرشده.'),
                ],
                [
                    'اولویت' => 'اول راهنمایی که هوتانا برای پرسشش نمایش دارد و صفحهٔ فروشش محصول موجود زیاد دارد.',
                    'منبع‌ها' => 'هر عدد یا ادعای علمی از برگهٔ محصول یا منبع معتبر ذکرشده در اجرا می‌آید؛ متن از جای دیگری کپی نمی‌شود.',
                ],
            ],
            MarketingSkill::HomepageLayout => [
                'صفحهٔ اصلی زنده در مرورگر (گوشی و دسکتاپ)، ردیف‌های home_widgets در پایگاه دادهٔ اصلی (فقط خواندن)، سرچ کنسول (عبارت‌هایی که به / می‌آیند؛ '.self::GSC_API.')، GA4 (تعامل و کلیک از صفحهٔ اصلی؛ '.self::GA4_API.')، سرعت صفحه (speed_field_data، speed_lab_test) و کاتالوگ (catalog_list_*).',
                [
                    self::field('ترتیب ویجت', 'home_widgets.sort, type, title_fa', 'پایگاه داده', 'ترتیب فعلی و پیشنهادی ویجت‌ها از بالا به پایین.'),
                    self::field('صفحهٔ اول', 'EAGER_WIDGETS', 'کد سایت', 'دو ویجت اول با خود صفحه می‌آیند؛ بقیه با اسکرول بارگذاری می‌شوند.'),
                    self::field('عبارت‌های صفحهٔ اصلی', 'query, clicks, impressions', 'Search Console API · page = /', 'جستجوهایی که به صفحهٔ اصلی می‌رسند.'),
                    self::field('کلیک از صفحهٔ اصلی', 'select_item, select_promotion', 'GA4 · runReport', 'کدام ویجت بیشترین کلیک را به دسته و محصول می‌فرستد.'),
                    self::field('LCP صفحهٔ اصلی', 'largest_contentful_paint', 'Chrome UX Report API', 'سرعت نمایش بزرگ‌ترین تصویر صفحهٔ اول، معمولاً بنر اول.'),
                ],
                ['اعمال' => 'مدیر ترتیب و زمان‌بندی را در «چیدمان صفحه اصلی» تغییر می‌دهد؛ ۲۸ روز بعد عددها را با این اجرا مقایسه کنید.'],
            ],
            MarketingSkill::AnalyticsEvents => [
                'کد سایت (کدام رویداد امروز فرستاده می‌شود)، ga4_list_events و ga4_funnel ('.self::GA4_API.')، و analytics_list_event_proposals برای پیشنهادهای قبلی.',
                [
                    self::field('رویدادهای زنده', 'eventName, eventCount', 'GA4 · runReport', 'آنچه GA4 واقعاً دریافت کرده.'),
                    self::field('مرحلهٔ بی‌رویداد', 'missing_steps', 'ga4_funnel', 'مرحله‌هایی از قیف خرید که سایت هنوز نمی‌فرستد.'),
                    self::field('رویداد کلیدی', 'keyEvents', 'GA4 Admin API · keyEvents', 'رویدادهایی که تبدیل حساب می‌شوند.'),
                    self::field('پیشنهادها', 'analytics_event_proposals', 'سرور اصلی', 'رویدادهای پیشنهادشده، تأییدشده و اجراشده.'),
                ],
                ['ترتیب' => 'اول تگ GA4 و رویدادهای خرید و سبد؛ بقیه بعد. فهرست کامل در «پیشنهاد رویدادها».'],
            ],
            MarketingSkill::TagManager => [
                'کد سایت (کد کانتینر GTM و dataLayer.push در قالب‌ها و جاوااسکریپت)؛ خود کانتینر از فایل خروجی آن (GTM → Admin → Export container، JSON) یا رابط GTM در Chrome شما، فقط خواندنی؛ ابزارهای gtm_* روی سرور MCP هنوز ساخته نشده‌اند (Tag Manager API v2). به‌علاوهٔ ga4_list_events و ga4_realtime ('.self::GA4_API.') و analytics_list_event_proposals.',
                [
                    self::field('شناسهٔ کانتینر', 'GTM-XXXXXXX (publicId)', 'GTM · containerVersion.container', 'کانتینری که سایت بار می‌کند.'),
                    self::field('تگ', 'tag[].name, type, firingTriggerId, paused', 'GTM container export', 'چه چیزی کجا فرستاده می‌شود؛ نوع gaawe = رویداد GA4، googtag = Google tag.'),
                    self::field('تریگر', 'trigger[].name, type (customEvent, init), customEventFilter', 'GTM container export', 'کی تگ اجرا شود؛ customEvent باید دقیقاً همان نام رویداد dataLayer باشد.'),
                    self::field('متغیر', 'variable[].name, type (v = Data Layer Variable), parameter dataLayerVersion/name', 'GTM container export', 'داده‌ای که از dataLayer برداشته می‌شود، مثل ecommerce.value.'),
                    self::field('نسخهٔ زنده', 'containerVersion.containerVersionId, fingerprint', 'GTM container export', 'نسخهٔ منتشرشده و تاریخش.'),
                    self::field('رویداد dataLayer', 'dataLayer.push({ event, ecommerce })', 'codebase', 'رویدادی که سایت به GTM می‌دهد.'),
                    self::field('دریافت در GA4', 'eventName, eventCount', 'GA4 · runReport / runRealtimeReport', 'آیا رویداد واقعاً به GA4 رسیده.'),
                ],
                [
                    'ساختن' => 'جدول «برنامهٔ کانتینر» را مرحله به مرحله در GTM بسازید و هر مرحله را در Preview بررسی کنید.',
                    'شمارش دوباره' => 'اگر هم کد gtag در سایت هست و هم Google tag در GTM، یکی را بردارید؛ وگرنه همهٔ بازدیدها دو بار شمرده می‌شوند.',
                    'پوشش' => 'جدول «پوشش» برای هر رویداد تأییدشده نشان می‌دهد کدام حلقه (سایت، تریگر، تگ، GA4) کم است.',
                ],
            ],
            MarketingSkill::MarketingPsychology => [
                'صفحه‌های زندهٔ سایت در مرورگر (اول موبایل)، کد قالب‌ها و پیامک‌ها، قیف خرید و صفحه‌های ورود GA4 ('.self::GA4_API.')، نظرهای خریداران، جستجوهای سایت و «خبرم کن» (فقط جمع‌ها)، و اجراهای قبلی analytics-attribution-cro، product-ux-codebase-growth و profit-unit-economics.',
                [
                    self::field('امتیاز مسیر', 'trust, fit, effort, motivation (1–5)', 'بازبینی مهارت', 'برای هر مرحله: اعتماد، تناسب کالا با خریدار، زحمت و انگیزه.'),
                    self::field('افت قیف', 'view_item → purchase, of_previous', 'ga4_funnel', 'مرحله‌ای که بیشترین خریدار را از دست می‌دهد، به تفکیک دستگاه.'),
                    self::field('نگرانی خریداران', 'comment themes, zero-result searches', 'MySQL · product_reviews, search_logs', 'پرسش‌ها و تردیدهایی که در نظرها و جستجوها تکرار می‌شوند.'),
                    self::field('تغییر', 'principle, before, after', 'بازبینی مهارت', 'اصل رفتاری، متن فعلی و متن پیشنهادی.'),
                ],
                ['اخلاق' => 'هر پیشنهاد با اطلاعات درست تردید را کم می‌کند؛ فوریت ساختگی، کمبود ساختگی و ادعای درمانی هرگز.'],
            ],
            MarketingSkill::SalesGrowth => [
                'پایگاه داده (سفارش‌ها، سبدها، لغو و بازگشت، «خبرم کن»؛ فقط جمع‌ها)، GA4 ('.self::GA4_API.')، کاتالوگ (موجودی، تخفیف، کالکشن)، کد پیامک‌ها و اجراهای profit-unit-economics، analytics-attribution-cro و hutana-google-trends.',
                [
                    self::field('میانگین سبد', 'AOV = revenue ÷ paid orders', 'MySQL · orders', 'میانگین مبلغ هر سفارش پرداخت‌شده.'),
                    self::field('خرید دوباره', 'repeat share, days to next order', 'MySQL · orders', 'سهم سفارش‌های مشتری‌های قبلی و فاصلهٔ معمول دو خرید.'),
                    self::field('سفارش از دست رفته', 'unpaid, expired, abandoned carts', 'MySQL · orders, carts', 'سفارش و سبدی که به پرداخت نرسید، با مبلغش.'),
                    self::field('خرید با هم', 'pair orders, lift', 'MySQL · order_items', 'دو کالایی که بیش از انتظار در یک سفارش می‌آیند.'),
                ],
                ['ترتیب' => 'اول نشتی‌های بزرگ (پرداخت‌نشده، سبد رهاشده)، بعد خرید دوباره، بعد افزایش سبد.'],
            ],
            MarketingSkill::PricingStrategy => [
                'سوابق قیمت هر کالا (قیمت مصرف‌کننده، قیمت فروش، حراج، نزدیک به انقضا)، هزینهٔ خرید از سند خرید و اجرای profit-unit-economics، فروش و رفتار خریدار در GA4 ('.self::GA4_API.')، پیشنهادهای شگفت‌انگیز و کدهای تخفیف، و قیمت همان کالا در ترب و چند فروشگاه ایرانی که در مرورگر خوانده می‌شود.',
                [
                    self::field('شاخص قیمت', 'Hutana price ÷ market median × 100', 'variant_prices + web', '۱۰۰ یعنی هم‌قیمت بازار؛ کمتر یعنی ارزان‌تر.'),
                    self::field('حاشیهٔ سود', '(price − cost) ÷ price', 'MySQL · variant_prices, purchase documents', 'سهم سود از قیمت فروش؛ بدون هزینه، برآورد علامت می‌خورد.'),
                    self::field('تخفیف همیشگی', 'same discount ≥ 60 days', 'variant_prices', 'تخفیفی که دیگر خود قیمت شده است.'),
                    self::field('حساسیت قیمت', 'conversion 14 days before/after a change', 'GA4 · itemsViewed, itemsPurchased', 'اثر تغییر قیمت بر خرید؛ با نمونهٔ کم فقط نشانه است.'),
                ],
                ['مرز' => 'هرگز بالاتر از قیمت مصرف‌کننده، هرگز «قیمت قبلی» ساختگی، و تخفیف زیان‌ده فقط به‌عنوان هزینهٔ جذب با هدف CAC.'],
            ],
            MarketingSkill::EntertainingMarketing => [
                'نظرها و جستجوهای خریداران، فروش، کالاهای هم‌خرید و قیمت‌ها از سرور MCP (shopper_signals، sales_report، pricing_list_prices؛ فقط جمع‌ها)، کاتالوگ (catalog_list_*)، قیف و تعامل در GA4 ('.self::GA4_API.')، پرسش‌های جستجو در سرچ کنسول ('.self::GSC_API.')، گوگل ترندز، و صفحه‌های امروز فروشگاه‌های هم‌حوزه و گزارش‌های منتشرشده که در مرورگر خوانده می‌شوند.',
                [
                    self::field('رادار ترند', 'trend, source, date, direction', 'Google Trends + web', 'ترند یا مناسبتی که امروز رو به رشد است و به کالاهای هوتانا می‌خورد.'),
                    self::field('قالب رقبا', 'store × format, read on', 'web (built-in browser)', 'قالب‌های سرگرم‌کننده‌ای که فروشگاه‌های هم‌حوزه امروز اجرا می‌کنند.'),
                    self::field('سطح شاهد', 'A published · B seen live · C trend only', 'بازبینی مهارت', 'A یعنی نتیجهٔ اندازه‌گیری‌شدهٔ منتشرشده با نشانی؛ C فقط آزمایش کوچک.'),
                    self::field('مسیر تا سبد', 'taps from format to add_to_cart', 'GA4 · add_to_cart', 'هر قالب باید با یکی دو ضربه به صفحهٔ کالا یا سبد برسد.'),
                ],
                ['مرز' => 'سرگرمی هدف نیست، راه خرید است؛ بدون شانس و قرعه، بدون فوریت ساختگی و بدون ادعای درمانی.'],
            ],
            MarketingSkill::Sitemap => [
                'نقشهٔ سایت که برنامه می‌سازد (seo_audit_sitemap: فایل‌ها، تعداد نشانی، lastmod، پاسخ ۲۰۰، noindex و canonical نمونه)، نقشه‌های ثبت‌شده در سرچ کنسول (gsc_list_sitemaps) و وضعیت ایندکس نمونه‌ها (gsc_inspect_url؛ '.self::GSC_API.')، صفحه‌هایی که از گوگل نمایش می‌گیرند (gsc_query_performance)، robots.txt (seo_audit_robots_and_crawl)، کاتالوگ (catalog_list_*) و کد سایت (SitemapUrls، SitemapAddresses).',
                [
                    self::field('فایل نقشه', 'files (section, products-n), urls', 'seo_audit_sitemap', 'هر فایل /sitemaps/… و چند نشانی دارد؛ سقف هر فایل ۵۰٬۰۰۰ است.'),
                    self::field('ثبت در گوگل', 'path, contents[].submitted, errors, warnings, lastDownloaded', 'Search Console API · sitemaps.list', 'کدام نقشه ثبت شده، گوگل آخرین بار کی خوانده و چه خطایی دیده.'),
                    self::field('وضعیت ایندکس', 'coverageState, googleCanonical', 'Search Console API · urlInspection.index.inspect', 'نمونه‌ای از هر بخش: ایندکس‌شده، خزیده‌شده ولی ایندکس‌نشده، کشف‌شده یا canonical دیگر.'),
                    self::field('جامانده از نقشه', 'missing_from_sitemap', 'Search Console API + کد سایت', 'صفحهٔ ایندکس‌پذیری که از گوگل نمایش می‌گیرد یا مسیر عمومی دارد ولی در نقشه نیست.'),
                    self::field('نباید در نقشه باشد', 'sitemap_non_200, sitemap_noindex, sitemap_not_canonical, thin', 'seo_audit_sitemap + کاتالوگ', 'نشانی خطادار، noindex، canonical دیگر، یا فهرستی با محصول موجود خیلی کم.'),
                    self::field('lastmod', 'lastmod', 'seo_audit_sitemap + کد سایت', 'تاریخ آخرین تغییر هر نشانی؛ فقط وقتی به کار گوگل می‌آید که با تغییر واقعی متن صفحه عوض شود.'),
                ],
                [
                    'اولویت' => 'اول نشانی‌های خطادار، noindex یا با canonical دیگر در نقشه و صفحه‌های پرنمایش جامانده، بعد صفحه‌های کم‌محتوای داخل نقشه و lastmod نادرست، بعد ساختار فایل‌ها و نقشهٔ تصویر.',
                    'نمونه است' => 'وضعیت ایندکس فقط برای نمونهٔ بازرسی‌شده است (هر بار تا ۲۰ نشانی)؛ نسبت هر بخش را با اجرای بعدی مقایسه کنید.',
                ],
            ],
            MarketingSkill::MarketingAnalysis => [
                'اجراهای مهارت‌های دیگر همین دور (marketing_get_analysis) و هر ابزاری که هنوز خوانده نشده: سرچ کنسول، GA4، ممیزی‌ها، کاتالوگ، پایگاه داده و وب.',
                [
                    self::field('عملکرد جستجو', 'clicks, impressions, ctr, position', 'Search Console API', 'خلاصهٔ دیده شدن در گوگل.'),
                    self::field('قیف و کانال‌ها', 'ga4_funnel, sessionDefaultChannelGroup', 'GA4 Data API', 'از کجا می‌آیند و کجا منصرف می‌شوند.'),
                    self::field('پوشش ردیابی', 'tracking_coverage', 'codebase + GA4 + hutana-analytics-events', 'کدام مرحله رویداد دارد و کدام ندارد.'),
                    self::field('تقویم تقاضا', 'demand_calendar', 'hutana-google-trends', 'کِی هر موضوع جستجو می‌شود.'),
                    self::field('کلمهٔ اصلی صفحه‌ها', 'main_keywords', 'run dataset', 'یک کلمهٔ اصلی برای هر صفحهٔ مهم.'),
                ],
                ['شروع' => 'از خلاصه و سه کار اول شروع کنید و آن‌ها را در «پیشنهادها» تأیید کنید.'],
            ],
        };
    }
}
