<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Queries\TagManagerReport;

/**
 * The «تحلیل» tab of the GA4 pages and of «کانتینر زنده»: plain-Persian findings read from one snapshot, each with its
 * level (danger «فوری», warning «فرصت», success «خوب», info «نکته»), the figures behind it and what to do next. The
 * thresholds are deliberately simple so a shop owner can check them against the charts.
 *
 * @phpstan-type Finding array{level: string, title: string, detail: string, items: list<string>, action: string|null}
 */
final readonly class AnalyticsFindings
{
    private const float LOW_ENGAGEMENT = 0.4;

    private const int ENOUGH_SESSIONS = 20;

    private const int ENOUGH_VIEWS = 20;

    /**
     * @return list<Finding>
     */
    public function overview(AnalyticsSnapshot $snapshot): array
    {
        $now = $snapshot->totals('current');
        $before = $snapshot->totals('baseline');
        $findings = [];
        $sessions = (int) ($now['sessions'] ?? 0);
        $previous = (int) ($before['sessions'] ?? 0);

        $findings[] = $previous === 0
            ? $this->finding('info', 'نخستین دوره با داده', 'GA4 در دورهٔ مقایسه چیزی ثبت نکرده؛ برای همین تغییرها «بدون دادهٔ قبلی» نشان داده می‌شوند. از دورهٔ بعد مقایسه معنا پیدا می‌کند.', [SearchConsoleFormat::number($sessions).' جلسه در این دوره'])
            : $this->finding(
                $sessions >= $previous ? 'success' : 'warning',
                $sessions >= $previous ? 'جلسه‌ها بیشتر شده' : 'جلسه‌ها کمتر شده',
                'جلسه‌های این دوره در برابر دورهٔ مقایسه.',
                [SearchConsoleFormat::number($previous).' ← '.SearchConsoleFormat::number($sessions).' ('.SearchConsoleFormat::change(SearchConsoleFormat::changePercent($previous, $sessions), 1, '٪').')'],
                $sessions >= $previous ? null : 'در «منابع ورودی» ببینید کدام کانال افت کرده.',
            );

        $engagement = (float) ($now['engagementRate'] ?? 0);

        if ($sessions > 0 && $engagement < self::LOW_ENGAGEMENT) {
            $findings[] = $this->finding('warning', 'بیشتر بازدیدکننده‌ها زود می‌روند', 'نرخ تعامل کمتر از ۴۰٪ است: بیشتر جلسه‌ها کمتر از ۱۰ ثانیه، با یک صفحه و بی‌هیچ کار مهمی تمام شده‌اند.', ['نرخ تعامل: '.SearchConsoleFormat::percent($engagement)], 'در «صفحه‌ها و ورود» صفحه‌های ورود با تعامل کم را پیدا کنید.');
        }

        $purchases = (int) ($now['ecommercePurchases'] ?? 0);
        $checkouts = (int) ($now['checkouts'] ?? 0);

        if ($purchases > 0) {
            $findings[] = $this->finding('success', 'فروش ثبت شده', 'خریدهایی که GA4 دید، با درآمد و میانگین هر سفارش (تومان). رقم واقعی فروش در پنل سفارش‌هاست و معمولاً کمی بیشتر است.', [
                SearchConsoleFormat::number($purchases).' خرید',
                'درآمد: '.AnalyticsFormat::toman($now['purchaseRevenue'] ?? 0),
                'میانگین سفارش: '.AnalyticsFormat::toman($now['averagePurchaseRevenue'] ?? 0),
            ]);
        } elseif ($checkouts > 0) {
            $findings[] = $this->finding('danger', 'تسویه هست ولی خرید نه', 'کسانی تسویه را شروع کردند ولی GA4 هیچ خریدی ندید. یا پرداخت مشکل دارد، یا رویداد purchase پس از بازگشت از درگاه فرستاده نمی‌شود.', [SearchConsoleFormat::number($checkouts).' شروع تسویه'], 'در «قیف خرید» ببینید مشتری‌ها در کدام مرحله می‌ریزند و با سفارش‌های پنل مقایسه کنید.');
        }

        return [...$findings, ...$this->gapFindings($snapshot)];
    }

    /**
     * @return list<Finding>
     */
    public function acquisition(AnalyticsSnapshot $snapshot): array
    {
        $channels = $snapshot->dataset('channels');
        $total = array_sum(array_column($channels, 'sessions_after'));
        $findings = [];

        if ($total === 0) {
            return [$this->finding('info', 'هنوز جلسه‌ای نیست', 'در این بازه GA4 جلسه‌ای ثبت نکرده.', [], null)];
        }

        usort($channels, fn (array $a, array $b): int => $b['sessions_after'] <=> $a['sessions_after']);
        $findings[] = $this->finding('info', 'سهم کانال‌ها', 'هر کانال چند درصد جلسه‌ها را آورده.', array_map(
            fn (array $row): string => AnalyticsFormat::channel((string) $row['sessionDefaultChannelGroup']).': '.SearchConsoleFormat::percent($row['sessions_after'] / $total),
            array_slice($channels, 0, 5),
        ));

        $weak = array_values(array_filter($channels, fn (array $row): bool => $row['sessions_after'] >= self::ENOUGH_SESSIONS && (float) $row['engagementRate_after'] < self::LOW_ENGAGEMENT));

        if ($weak !== []) {
            $findings[] = $this->finding('warning', 'کانال‌هایی که بازدیدکنندهٔ کم‌علاقه می‌آورند', 'این کانال‌ها جلسهٔ زیادی دارند ولی نرخ تعاملشان زیر ۴۰٪ است.', array_map(
                fn (array $row): string => AnalyticsFormat::channel((string) $row['sessionDefaultChannelGroup']).': '.SearchConsoleFormat::percent($row['engagementRate_after']),
                $weak,
            ), 'صفحهٔ ورودی که این کانال‌ها به آن می‌فرستند را با آنچه وعده داده‌اید (پست، تبلیغ، لینک) هماهنگ کنید.');
        }

        $selling = array_values(array_filter($channels, fn (array $row): bool => $row['purchaseRevenue_after'] > 0));

        if ($selling !== []) {
            usort($selling, fn (array $a, array $b): int => $b['purchaseRevenue_after'] <=> $a['purchaseRevenue_after']);
            $findings[] = $this->finding('success', 'کانال‌هایی که فروش آوردند', 'درآمد هر کانال در این دوره.', array_map(
                fn (array $row): string => AnalyticsFormat::channel((string) $row['sessionDefaultChannelGroup']).': '.AnalyticsFormat::toman($row['purchaseRevenue_after']),
                $selling,
            ));
        }

        $organic = array_values(array_filter($channels, fn (array $row): bool => $row['sessionDefaultChannelGroup'] === 'Organic Search'))[0] ?? null;

        if ($organic !== null) {
            $findings[] = $this->finding('info', 'جستجوی گوگل', 'جلسه‌هایی که از نتایج رایگان گوگل آمدند. با کلیک‌های «نمای کلی» سرچ کنسول مقایسه کنید؛ کمی کمتر بودن عادی است.', [SearchConsoleFormat::number($organic['sessions_after']).' جلسه']);
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function pages(AnalyticsSnapshot $snapshot): array
    {
        $landing = $snapshot->dataset('landing_pages');
        $findings = [];
        $weak = array_values(array_filter($landing, fn (array $row): bool => $row['sessions_after'] >= self::ENOUGH_SESSIONS && (float) $row['engagementRate_after'] < self::LOW_ENGAGEMENT));
        usort($weak, fn (array $a, array $b): int => $b['sessions_after'] <=> $a['sessions_after']);

        if ($weak !== []) {
            $findings[] = $this->finding('warning', 'صفحه‌های ورود با تعامل کم', 'بازدیدکننده‌های زیادی از این صفحه‌ها وارد شدند ولی بیشترشان بی‌هیچ کاری رفتند.', array_map(
                fn (array $row): string => $row['landingPage'].' — '.SearchConsoleFormat::number($row['sessions_after']).' جلسه، تعامل '.SearchConsoleFormat::percent($row['engagementRate_after']),
                array_slice($weak, 0, 8),
            ), 'بالای این صفحه‌ها را بررسی کنید: سرعت، محصول موجود، متن روشن و دکمهٔ خرید در نگاه اول.');
        }

        $selling = array_values(array_filter($landing, fn (array $row): bool => $row['ecommercePurchases_after'] > 0));
        usort($selling, fn (array $a, array $b): int => $b['purchaseRevenue_after'] <=> $a['purchaseRevenue_after']);

        if ($selling !== []) {
            $findings[] = $this->finding('success', 'صفحه‌های ورودی که به خرید رسیدند', 'جلسه‌هایی که با این صفحه شروع شدند و به خرید ختم شدند.', array_map(
                fn (array $row): string => $row['landingPage'].' — '.AnalyticsFormat::toman($row['purchaseRevenue_after']),
                array_slice($selling, 0, 8),
            ), 'این صفحه‌ها را در منو، صفحهٔ اصلی و لینک‌های داخلی جلوتر بگذارید.');
        }

        return $findings === [] ? [$this->finding('info', 'نکتهٔ خاصی نیست', 'هیچ صفحهٔ ورودی با جلسهٔ کافی و تعامل کم پیدا نشد.', [], null)] : $findings;
    }

    /**
     * @return list<Finding>
     */
    public function products(AnalyticsSnapshot $snapshot): array
    {
        $products = $snapshot->dataset('products');
        $findings = [];
        $stuck = array_values(array_filter($products, fn (array $row): bool => $row['itemsViewed'] >= self::ENOUGH_VIEWS && $row['itemsAddedToCart'] === 0));
        usort($stuck, fn (array $a, array $b): int => $b['itemsViewed'] <=> $a['itemsViewed']);

        if ($stuck !== []) {
            $findings[] = $this->finding('warning', 'محصول‌های پربازدیدی که به سبد نمی‌روند', 'دست‌کم ۲۰ بار دیده شده‌اند و هیچ‌کس آن‌ها را به سبد نبرده.', array_map(
                fn (array $row): string => ($row['itemName'] ?: $row['itemId']).' — '.SearchConsoleFormat::number($row['itemsViewed']).' بار دیده‌شده',
                array_slice($stuck, 0, 8),
            ), 'قیمت را با رقیب‌ها، عکس‌ها، توضیح، موجودی و تاریخ انقضای نمایش‌داده‌شده را بررسی کنید.');
        }

        $sold = array_values(array_filter($products, fn (array $row): bool => $row['itemsPurchased'] > 0));
        usort($sold, fn (array $a, array $b): int => $b['itemRevenue'] <=> $a['itemRevenue']);

        if ($sold !== []) {
            $findings[] = $this->finding('success', 'پرفروش‌ها', 'محصول‌هایی که در این دوره خریده شدند، با درآمدشان.', array_map(
                fn (array $row): string => ($row['itemName'] ?: $row['itemId']).' — '.SearchConsoleFormat::number($row['itemsPurchased']).' عدد، '.AnalyticsFormat::toman($row['itemRevenue']),
                array_slice($sold, 0, 8),
            ), 'این محصول‌ها را در صفحهٔ اصلی و کالکشن‌ها نگه دارید و موجودی‌شان را زودتر سفارش دهید.');
        }

        $viewed = array_sum(array_column($products, 'itemsViewed'));
        $carted = array_sum(array_column($products, 'itemsAddedToCart'));

        if ($viewed > 0) {
            $findings[] = $this->finding('info', 'از دیدن تا سبد', 'از هر صد بار دیده‌شدن یک محصول، چند بار به سبد رفت. در فروشگاه‌های آرایشی ۵ تا ۱۰ درصد معمول است.', ['نرخ افزودن به سبد: '.SearchConsoleFormat::percent(AnalyticsFormat::share($carted, $viewed))]);
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function funnel(AnalyticsSnapshot $snapshot): array
    {
        $users = array_column($snapshot->dataset('funnel'), 'totalUsers', 'eventName');
        $findings = [];
        $worst = null;
        $previousStep = null;
        $missing = [];

        foreach (AnalyticsSiteEvents::FUNNEL as $step) {
            $count = (int) ($users[$step] ?? 0);

            if ($previousStep !== null && (int) ($users[$previousStep] ?? 0) > 0) {
                $kept = $count / (int) $users[$previousStep];

                if ($worst === null || $kept < $worst['kept']) {
                    $worst = ['from' => $previousStep, 'to' => $step, 'kept' => $kept];
                }

                if ($count === 0) {
                    $missing[] = AnalyticsSiteEvents::label($step);
                }
            }

            $previousStep = $step;
        }

        if ($worst !== null) {
            $findings[] = $this->finding('danger', 'بیشترین ریزش', 'مرحله‌ای که بیشترین کاربر را از دست می‌دهد.', [
                AnalyticsSiteEvents::label($worst['from']).' ← '.AnalyticsSiteEvents::label($worst['to']).': فقط '.SearchConsoleFormat::percent($worst['kept']).' ادامه دادند',
            ], match ($worst['to']) {
                'select_item', 'view_item' => 'فهرست‌ها را جذاب‌تر کنید: عکس و قیمت روشن، مرتب‌سازی درست و محصول‌های موجود اول.',
                'add_to_cart' => 'صفحهٔ محصول را بهتر کنید: قیمت، عکس، توضیح، موجودی، ضمانت و دکمهٔ افزودن در نگاه اول.',
                'view_cart', 'begin_checkout' => 'مسیر سبد تا تسویه را کوتاه کنید و هزینهٔ ارسال را زودتر نشان دهید.',
                'add_shipping_info', 'add_payment_info' => 'فرم نشانی، روش‌های ارسال و ورود با پیامک را ساده‌تر کنید.',
                default => 'درگاه پرداخت و بازگشت از آن را بررسی کنید؛ سفارش‌های پرداخت‌نشده را در پنل ببینید.',
            });
        }

        if ($missing !== []) {
            $findings[] = $this->finding('warning', 'مرحله‌های بی‌داده', 'این مرحله‌ها در این دوره هیچ کاربری نداشتند در حالی که مرحلهٔ قبلشان داشت. یا کسی تا آنجا نرفته، یا رویدادشان به GA4 نمی‌رسد.', $missing, 'در «کانتینر زنده» ببینید تگ این رویدادها هست و در «رویدادهای دریافتی» رسیدنشان را بررسی کنید.');
        }

        $first = (int) ($users['view_item'] ?? 0);
        $bought = (int) ($users['purchase'] ?? 0);

        if ($first > 0) {
            $findings[] = $this->finding($bought > 0 ? 'success' : 'info', 'از دیدن محصول تا خرید', 'سهم کاربرانی که صفحهٔ محصول دیدند و خرید کردند.', [SearchConsoleFormat::percent(AnalyticsFormat::share($bought, $first)).' ('.SearchConsoleFormat::number($bought).' از '.SearchConsoleFormat::number($first).')']);
        }

        return $findings === [] ? [$this->finding('info', 'هنوز قیفی نیست', 'در این دوره هیچ‌کدام از رویدادهای قیف خرید به GA4 نرسیده.', [], null)] : $findings;
    }

    /**
     * @return list<Finding>
     */
    public function events(AnalyticsSnapshot $snapshot): array
    {
        $received = array_column($snapshot->dataset('events'), 'eventCount_after', 'eventName');
        $findings = [];
        $silent = array_values(array_filter(array_keys(AnalyticsSiteEvents::EVENTS), fn (string $event): bool => (int) ($received[$event] ?? 0) === 0));

        if ($silent !== []) {
            $findings[] = $this->finding('warning', 'رویدادهای سایت که هنوز نرسیده‌اند', 'سایت این رویدادها را به تگ منیجر می‌فرستد ولی GA4 در این دوره هیچ‌کدام را دریافت نکرده. رویدادهای ورود، تسویه و خرید تا کسی آن کار را نکند نمی‌رسند.', array_map(
                fn (string $event): string => $event.' — '.AnalyticsSiteEvents::EVENTS[$event]['label'],
                $silent,
            ), 'اگر مطمئنید آن کار انجام شده، در «کانتینر زنده» تریگر و تگ همان رویداد را بررسی کنید.');
        } else {
            $findings[] = $this->finding('success', 'همهٔ رویدادهای سایت می‌رسند', 'هر ۱۷ رویداد سایت در این دوره دست‌کم یک بار به GA4 رسیده.', []);
        }

        $keyEvents = $snapshot->keyEvents();

        if ($keyEvents !== [] && ! in_array('purchase', $keyEvents, true)) {
            $findings[] = $this->finding('warning', 'خرید رویداد کلیدی نیست', 'purchase در GA4 به‌عنوان رویداد کلیدی (تبدیل) علامت نخورده، پس نرخ تبدیل و ارزش کانال‌ها درست حساب نمی‌شود.', [], 'در GA4 ← Admin ← Events کنار purchase را روشن کنید.');
        }

        $unusedKey = array_values(array_filter($keyEvents, fn (string $event): bool => (int) ($received[$event] ?? 0) === 0));

        if ($unusedKey !== []) {
            $findings[] = $this->finding('info', 'رویدادهای کلیدی بی‌داده', 'این رویدادها در GA4 کلیدی‌اند ولی در این دوره نرسیده‌اند.', $unusedKey, 'اگر سایت هیچ‌وقت آن‌ها را نمی‌فرستد (مثل close_convert_lead)، از کلیدی بیرون بیاورید.');
        }

        $other = array_values(array_filter($snapshot->dataset('events'), fn (array $row): bool => $row['origin'] === 'other' && $row['eventCount_after'] > 0));

        if ($other !== []) {
            $findings[] = $this->finding('info', 'رویدادهای ناشناخته', 'رویدادهایی که نه سایت هوتانا می‌فرستد و نه GA4 خودش می‌سازد؛ شاید از تگ دیگری در GTM یا ابزار دیگری باشند.', array_map(fn (array $row): string => (string) $row['eventName'], $other));
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function audience(AnalyticsSnapshot $snapshot): array
    {
        $devices = array_column($snapshot->dataset('devices'), null, 'deviceCategory');
        $findings = [];
        $users = array_sum(array_column($devices, 'activeUsers_after'));

        if ($users > 0 && isset($devices['mobile'])) {
            $mobile = $devices['mobile'];
            $items = ['سهم موبایل: '.SearchConsoleFormat::percent($mobile['activeUsers_after'] / $users), 'تعامل موبایل: '.SearchConsoleFormat::percent($mobile['engagementRate_after'])];

            if (isset($devices['desktop'])) {
                $items[] = 'تعامل کامپیوتر: '.SearchConsoleFormat::percent($devices['desktop']['engagementRate_after']);
            }

            $gap = isset($devices['desktop']) && (float) $devices['desktop']['engagementRate_after'] - (float) $mobile['engagementRate_after'] > 0.1;
            $findings[] = $this->finding($gap ? 'warning' : 'info', $gap ? 'موبایل از کامپیوتر عقب است' : 'بیشتر مشتری‌ها با موبایل می‌آیند', $gap
                ? 'تعامل در موبایل بیش از ۱۰ واحد کمتر از کامپیوتر است، در حالی که بیشتر بازدیدکننده‌ها با موبایل می‌آیند.'
                : 'سهم موبایل و تعامل آن در برابر کامپیوتر.', $items, $gap ? 'سرعت و چیدمان موبایل را با «سرعت صفحه» و /product-ux-codebase-growth بررسی کنید.' : null);
        }

        $types = array_column($snapshot->dataset('user_types'), null, 'newVsReturning');

        if (isset($types['returning'], $types['new'])) {
            $findings[] = $this->finding('info', 'برگشتی‌ها', 'بازدیدکننده‌های برگشتی معمولاً بیشتر می‌خرند. سهمشان را با پیامک، علاقه‌مندی‌ها و «خبرم کن» بالا ببرید.', [
                'برگشتی: '.SearchConsoleFormat::number($types['returning']['activeUsers']).' کاربر، درآمد '.AnalyticsFormat::toman($types['returning']['purchaseRevenue']),
                'تازه: '.SearchConsoleFormat::number($types['new']['activeUsers']).' کاربر، درآمد '.AnalyticsFormat::toman($types['new']['purchaseRevenue']),
            ]);
        }

        $hours = $snapshot->dataset('hours');

        if ($hours !== []) {
            usort($hours, fn (array $a, array $b): int => $b['sessions'] <=> $a['sessions']);
            $findings[] = $this->finding('info', 'شلوغ‌ترین ساعت‌ها', 'سه ساعتی که بیشترین جلسه را داشتند؛ برای پیامک، پست و پیشنهاد لحظه‌ای.', array_map(fn (array $row): string => 'ساعت '.SearchConsoleFormat::number((int) $row['hour']).': '.SearchConsoleFormat::number($row['sessions']).' جلسه', array_slice($hours, 0, 3)));
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function behavior(AnalyticsSnapshot $snapshot): array
    {
        $findings = $this->gapFindings($snapshot);
        $types = $snapshot->dataset('filter_types');

        if ($types !== []) {
            usort($types, fn (array $a, array $b): int => $b['eventCount'] <=> $a['eventCount']);
            $findings[] = $this->finding('info', 'فیلترهای پرکاربرد', 'مشتری‌ها بیشتر با این فیلترها فهرست را کوچک کردند؛ همین‌ها را در موبایل جلوتر بگذارید.', array_map(
                fn (array $row): string => (AnalyticsFormat::FILTER_TYPE_LABELS[(string) $row['customEvent:filter_type']] ?? (string) $row['customEvent:filter_type']).': '.SearchConsoleFormat::number($row['eventCount']),
                array_slice($types, 0, 5),
            ));
        }

        $terms = $snapshot->dataset('search_terms');

        if ($terms === []) {
            $findings[] = $this->finding('info', 'عبارت جستجوی سایت ثبت نشده', 'GA4 جستجوی سایت را از پارامتر q در نشانی /search می‌شناسد (Enhanced measurement ← Site search). اگر خالی است، آن تنظیم را در GA4 بررسی کنید؛ جستجوهای بی‌نتیجه در «جستجوی سایت» پنل هم هست.', []);
        } else {
            $findings[] = $this->finding('info', 'پرجستجوترین عبارت‌ها', 'آنچه مردم در جستجوی خود هوتانا نوشتند؛ کالاهایی که نداریم را تأمین کنید و برای املاهای دیگر مترادف بسازید.', array_map(fn (array $row): string => $row['searchTerm'].' ('.SearchConsoleFormat::number($row['eventCount']).')', array_slice($terms, 0, 8)), '/hutana-search-synonyms');
        }

        return $findings;
    }

    /**
     * «کانتینر زنده»: unpublished changes, site events with no tag or not reaching GA4, paused tags.
     *
     * @return list<Finding>
     */
    public function tagManager(TagManagerSnapshot $snapshot, ?AnalyticsSnapshot $analytics): array
    {
        $findings = [];
        $coverage = TagManagerReport::coverage($snapshot, $analytics);
        $untagged = array_values(array_filter($coverage, fn (array $row): bool => $row['status'] === 'no_tag'));
        $silent = array_values(array_filter($coverage, fn (array $row): bool => $row['status'] === 'not_received'));
        $unpublished = $snapshot->dataset('unpublished');

        if ($unpublished !== []) {
            $findings[] = $this->finding('warning', 'تغییرهای منتشرنشده', 'این تغییرها در فضای کاری GTM هستند ولی بازدیدکننده‌ها هنوز نسخهٔ منتشرشده را می‌گیرند.', array_map(fn (array $change): string => $change['kind'].': '.$change['name'].' ('.$change['change'].')', $unpublished), 'در GTM با Preview امتحان کنید، بعد Submit و Publish.');
        }

        if ($untagged !== []) {
            $findings[] = $this->finding('danger', 'رویدادهایی که هیچ تگی ندارند', 'سایت این رویدادها را به dataLayer می‌فرستد ولی هیچ تریگر و تگ فعالی در کانتینر آن‌ها را به GA4 نمی‌برد.', array_map(fn (array $row): string => $row['event'].' — '.$row['label'], $untagged), 'یک تریگر Custom Event با همین نام و یک تگ GA4 Event برایش بسازید (راهنمای #109).');
        } else {
            $findings[] = $this->finding('success', 'همهٔ رویدادهای سایت تگ دارند', 'برای هر ۱۷ رویداد سایت دست‌کم یک تریگر و تگ فعال هست.', []);
        }

        if ($silent !== []) {
            $findings[] = $this->finding('info', 'تگ دارند ولی هنوز در GA4 نیستند', 'تگ این رویدادها هست ولی در ۲۸ روز گذشته به GA4 نرسیده‌اند؛ معمولاً یعنی هنوز کسی آن کار را نکرده (ورود، تسویه، خرید).', array_map(fn (array $row): string => $row['event'].' — '.$row['label'], $silent));
        }

        $paused = array_values(array_filter($snapshot->dataset('tags'), fn (array $tag): bool => $tag['paused']));

        if ($paused !== []) {
            $findings[] = $this->finding('warning', 'تگ‌های متوقف', 'این تگ‌ها در کانتینر هستند ولی اجرا نمی‌شوند.', array_column($paused, 'name'), null);
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    private function gapFindings(AnalyticsSnapshot $snapshot): array
    {
        $gaps = $snapshot->gaps();

        if ($gaps === []) {
            return [];
        }

        $custom = array_keys(array_filter($gaps, fn (string $key): bool => str_starts_with($key, 'filter') || $key === 'methods', ARRAY_FILTER_USE_KEY));

        return [$this->finding('warning', 'گزارش‌هایی که GA4 نداد', $custom !== []
            ? 'بعد سفارشی filter_type، filter_value، item_list_id و method هنوز در GA4 ثبت نشده‌اند، پس گزارش فیلترها، گفت‌وگو و روش ورود خالی می‌ماند.'
            : 'بعضی بخش‌ها از GA4 نیامد؛ دلیل هر کدام:', array_map(fn (string $key, string $reason): string => $key.': '.$reason, array_keys($gaps), $gaps), $custom !== []
            ? 'در GA4 ← Admin ← Data display ← Custom definitions برای هر کدام یک بعد سفارشی با Scope: Event بسازید.'
            : null)];
    }

    /**
     * @param  list<string>  $items
     * @return Finding
     */
    private function finding(string $level, string $title, string $detail, array $items, ?string $action = null): array
    {
        return ['level' => $level, 'title' => $title, 'detail' => $detail, 'items' => $items, 'action' => $action];
    }
}
