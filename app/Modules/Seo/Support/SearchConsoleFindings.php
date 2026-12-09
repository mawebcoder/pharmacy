<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Mcp\Support\SearchConsoleInsights;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use Carbon\CarbonImmutable;

/**
 * The «تحلیل» tab of each marketing page: a senior SEO's reading of one Search Console snapshot, in Persian, with the
 * figures it rests on and what to do next. Fixed rules with fixed thresholds, so the same data always gives the same
 * advice; nothing is written by a model. Advice on health products stays to titles, descriptions and links, never to
 * claims.
 *
 * @phpstan-type Finding array{level: 'danger'|'warning'|'info'|'success', title: string, detail: string, items: list<string>, action: string|null}
 */
final readonly class SearchConsoleFindings
{
    /** Below this many impressions in the period, trends are noise: every page says so first. */
    public const int LOW_DATA_IMPRESSIONS = 1000;

    /** A page not crawled for this many days is flagged. */
    public const int STALE_CRAWL_DAYS = 30;

    public const array DEVICE_LABELS = ['MOBILE' => 'موبایل', 'DESKTOP' => 'دسکتاپ', 'TABLET' => 'تبلت'];

    public const array PAGE_TYPE_LABELS = [
        'home' => 'صفحهٔ اصلی',
        'product' => 'محصول',
        'category' => 'دسته‌بندی',
        'brand' => 'برند',
        'collection' => 'کالکشن',
        'tag' => 'برچسب',
        'page' => 'صفحهٔ ثابت',
        'other' => 'سایر',
    ];

    public function __construct(private SearchConsoleInsights $insights) {}

    /**
     * @return list<Finding>
     */
    public function overview(SearchConsoleSnapshot $snapshot): array
    {
        $now = $snapshot->totals('current');
        $before = $snapshot->totals('baseline');
        $findings = $this->lowData($snapshot);

        foreach (['clicks' => 'کلیک', 'impressions' => 'نمایش'] as $metric => $label) {
            $change = SearchConsoleFormat::changePercent((int) ($before[$metric] ?? 0), (int) ($now[$metric] ?? 0));
            $findings[] = $this->finding(
                $change === null ? 'info' : ($change >= 0 ? 'success' : ($change <= -20 ? 'danger' : 'warning')),
                "{$label}: ".SearchConsoleFormat::number($now[$metric] ?? 0),
                $change === null
                    ? 'در دورهٔ مقایسه '.$label.'ی ثبت نشده بود؛ تغییر قابل محاسبه نیست.'
                    : 'نسبت به دورهٔ مقایسه ('.SearchConsoleFormat::number($before[$metric] ?? 0).') '.SearchConsoleFormat::change($change, 1, '٪').' تغییر کرده است.',
            );
        }

        $positionNow = (float) ($now['position'] ?? 0);
        $positionBefore = (float) ($before['position'] ?? 0);

        if ($positionNow > 0 && $positionBefore > 0) {
            $better = $positionNow < $positionBefore;
            $findings[] = $this->finding(
                $better ? 'success' : 'warning',
                'میانگین جایگاه: '.SearchConsoleFormat::position($positionNow),
                'در دورهٔ مقایسه '.SearchConsoleFormat::position($positionBefore).' بود؛ عدد کمتر یعنی جایگاه بهتر، پس '.($better ? 'بهتر شده است.' : 'افت کرده است.'),
            );
        }

        $pages = $snapshot->dataset('pages');
        usort($pages, fn (array $a, array $b): int => $b['clicks_change'] <=> $a['clicks_change']);
        $gainers = array_filter(array_slice($pages, 0, 3), fn (array $row): bool => $row['clicks_change'] > 0);
        $losers = array_filter(array_slice(array_reverse($pages), 0, 3), fn (array $row): bool => $row['clicks_change'] < 0);

        if ($gainers !== []) {
            $findings[] = $this->finding('success', 'بیشترین رشد کلیک', 'صفحه‌هایی که بیشترین کلیک تازه را آوردند.', array_map($this->pageChangeLine(...), array_values($gainers)));
        }

        if ($losers !== []) {
            $findings[] = $this->finding('danger', 'بیشترین افت کلیک', 'صفحه‌هایی که بیشترین کلیک را از دست دادند؛ در «صفحات و فرصت‌ها» علتشان را ببینید.', array_map($this->pageChangeLine(...), array_values($losers)), 'عنوان، توضیحات متا و موجودی این صفحه‌ها را بررسی کنید.');
        }

        $actions = array_filter([
            count($snapshot->dataset('striking')) > 0 ? SearchConsoleFormat::number(count($snapshot->dataset('striking'))).' عبارت در جایگاه ۴ تا ۲۰ («کلمات کلیدی»)' : null,
            count($snapshot->dataset('ctr_anomalies')) > 0 ? SearchConsoleFormat::number(count($snapshot->dataset('ctr_anomalies'))).' صفحه با CTR پایین ‌نسبت به جایگاه («صفحات و فرصت‌ها»)' : null,
            ($notIndexed = count(array_filter($snapshot->dataset('inspections'), fn (array $row): bool => ($row['verdict'] ?? null) !== null && $row['verdict'] !== 'PASS'))) > 0 ? SearchConsoleFormat::number($notIndexed).' صفحهٔ بررسی‌شده که ایندکس نیست («ایندکس و نقشهٔ سایت»)' : null,
            ($sitemapErrors = array_sum(array_column($snapshot->dataset('sitemaps'), 'errors'))) > 0 ? SearchConsoleFormat::number($sitemapErrors).' خطا در نقشه‌های سایت ارسال‌شده' : null,
        ]);

        if ($actions !== []) {
            $findings[] = $this->finding('warning', 'کارهای اولویت‌دار', 'از بیشترین اثر به کمترین:', array_values($actions));
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function queries(SearchConsoleSnapshot $snapshot): array
    {
        $queries = $snapshot->dataset('queries');
        $findings = $this->lowData($snapshot);
        $striking = $snapshot->dataset('striking');

        $findings[] = $striking === []
            ? $this->finding('info', 'عبارتی در فاصلهٔ صفحهٔ اول نیست', 'هیچ عبارتی با دست‌کم ۱۰ نمایش در جایگاه ۴ تا ۲۰ نیست.')
            : $this->finding(
                'warning',
                'نزدیک صفحهٔ اول: '.SearchConsoleFormat::number(count($striking)).' عبارت',
                'جایگاه ۴ تا ۲۰ با نمایش کافی؛ کمی بهبود این صفحه‌ها را به بالای نتایج می‌برد.',
                array_map(fn (array $row): string => '«'.$row['query'].'» — جایگاه '.SearchConsoleFormat::position($row['position']).'، '.SearchConsoleFormat::number($row['impressions']).' نمایش'.($row['landing_path'] !== null ? '؛ صفحهٔ هدف '.$row['landing_path'] : '؛ صفحهٔ هدفی برایش نداریم'), array_slice($striking, 0, 10)),
                'عبارت را در ابتدای عنوان سئو و توضیحات متای صفحهٔ هدف بیاورید و از صفحه‌های مرتبط با متن لینک توصیفی به آن لینک دهید.',
            );

        $new = array_values(array_filter($queries, fn (array $row): bool => $row['impressions_before'] === 0 && $row['impressions_after'] > 0));
        usort($new, fn (array $a, array $b): int => $b['impressions_after'] <=> $a['impressions_after']);

        if ($new !== []) {
            $findings[] = $this->finding('success', 'عبارت‌های تازه: '.SearchConsoleFormat::number(count($new)), 'در دورهٔ مقایسه نمایشی نداشتند.', array_map(fn (array $row): string => '«'.$row['query'].'» — '.SearchConsoleFormat::number($row['impressions_after']).' نمایش، جایگاه '.SearchConsoleFormat::position($row['position_after']), array_slice($new, 0, 8)));
        }

        $lost = array_values(array_filter($queries, fn (array $row): bool => $row['impressions_before'] >= 10 && $row['impressions_after'] === 0));

        if ($lost !== []) {
            $findings[] = $this->finding('danger', 'عبارت‌های ازدست‌رفته: '.SearchConsoleFormat::number(count($lost)), 'در دورهٔ مقایسه دست‌کم ۱۰ نمایش داشتند و حالا هیچ.', array_map(fn (array $row): string => '«'.$row['query'].'» — قبلاً '.SearchConsoleFormat::number($row['impressions_before']).' نمایش', array_slice($lost, 0, 8)), 'ببینید صفحهٔ این عبارت‌ها هنوز در دسترس و موجود است یا نشانی‌اش عوض شده.');
        }

        $decayed = $this->insights->decayed($queries, 'impressions', 30, 50);

        if ($decayed !== []) {
            $findings[] = $this->finding('warning', 'افت نمایش: '.SearchConsoleFormat::number(count($decayed)).' عبارت', 'دست‌کم ۳۰٪ افت از دست‌کم ۵۰ نمایش.', array_map(fn (array $row): string => '«'.$row['query'].'» — '.SearchConsoleFormat::number($row['impressions_before']).' ← '.SearchConsoleFormat::number($row['impressions_after']), array_slice($decayed, 0, 8)));
        }

        $cannibalized = $this->insights->cannibalized($snapshot->dataset('query_pages'), 5);

        if ($cannibalized !== []) {
            $findings[] = $this->finding(
                'warning',
                'رقابت صفحه‌ها سر یک عبارت: '.SearchConsoleFormat::number(count($cannibalized)),
                'چند صفحهٔ هوتانا برای یک عبارت نمایش می‌گیرند و نمایش را بین خودشان تقسیم می‌کنند.',
                array_map(fn (array $row): string => '«'.$row['query'].'» — '.implode('، ', array_map(fn (array $page): string => (string) ($page['path'] ?? $page['page']), $row['pages'])), array_slice($cannibalized, 0, 8)),
                'برای هر عبارت یک صفحهٔ اصلی انتخاب کنید (اولین صفحهٔ هر ردیف بیشترین کلیک را دارد)، عنوان بقیه را متمایز کنید و از آن‌ها به صفحهٔ اصلی لینک دهید.',
            );
        }

        $lowCtr = $this->insights->ctrAnomalies($snapshot->dataset('query_pages'), 20);

        if ($lowCtr !== []) {
            $findings[] = $this->finding('warning', 'CTR پایین با جایگاه خوب: '.SearchConsoleFormat::number(count($lowCtr)), 'در ده نتیجهٔ اول دیده می‌شوند اما کمتر از نصف کلیکی را می‌گیرند که جایگاهشان انتظار دارد.', array_map(fn (array $row): string => '«'.$row['query'].'» در '.($row['path'] ?? $row['page']).' — CTR '.SearchConsoleFormat::percent($row['ctr']).' به‌جای '.SearchConsoleFormat::percent($row['expected_ctr']), array_slice($lowCtr, 0, 8)), 'عنوان و توضیحات متا را طوری بنویسید که دقیقاً به همین جستجو پاسخ دهد.');
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function pages(SearchConsoleSnapshot $snapshot): array
    {
        $findings = $this->lowData($snapshot);
        $anomalies = $snapshot->dataset('ctr_anomalies');

        if ($anomalies !== []) {
            $findings[] = $this->finding(
                'warning',
                'نمایش زیاد، کلیک کم: '.SearchConsoleFormat::number(count($anomalies)).' صفحه',
                'جایگاه خوب دارند اما عنوان یا توضیحاتشان کاربر را به کلیک نمی‌کشاند. عنوان و توضیحات فعلی کنار هر صفحه آمده است.',
                array_map(fn (array $row): string => ($row['path'] ?? $row['page']).' — CTR '.SearchConsoleFormat::percent($row['ctr']).' به‌جای '.SearchConsoleFormat::percent($row['expected_ctr']).'؛ عنوان: «'.($row['title'] ?? '—').'»', array_slice($anomalies, 0, 10)),
                'عنوان سئو را ۱۰ تا ۵۱ نویسه با عبارت اصلی در ابتدا، و توضیحات متا را ۷۰ تا ۱۵۵ نویسه، دقیق و یکتا بنویسید.',
            );
        }

        $decayed = $this->insights->decayed($snapshot->dataset('pages'), 'impressions', 30, 50);

        if ($decayed !== []) {
            $findings[] = $this->finding('danger', 'افت نمایش صفحه‌ها: '.SearchConsoleFormat::number(count($decayed)), 'دست‌کم ۳۰٪ افت از دست‌کم ۵۰ نمایش.', array_map(fn (array $row): string => ($row['path'] ?? $row['page']).' — '.SearchConsoleFormat::number($row['impressions_before']).' ← '.SearchConsoleFormat::number($row['impressions_after']).'، جایگاه '.SearchConsoleFormat::position($row['position_before']).' ← '.SearchConsoleFormat::position($row['position_after']), array_slice($decayed, 0, 10)), 'محتوا، موجودی و تاریخ به‌روزرسانی این صفحه‌ها را بررسی کنید.');
        }

        $ranking = [];

        foreach ($snapshot->dataset('query_pages') as $row) {
            if ($row['impressions'] > ($ranking[$row['query']]['impressions'] ?? -1)) {
                $ranking[$row['query']] = $row;
            }
        }

        $mismatched = array_values(array_filter($snapshot->dataset('striking'), fn (array $row): bool => $row['landing_path'] !== null && isset($ranking[$row['query']]) && $ranking[$row['query']]['path'] !== $row['landing_path']));

        if ($mismatched !== []) {
            $findings[] = $this->finding('warning', 'گوگل صفحهٔ دیگری را نشان می‌دهد', 'برای این عبارت‌ها صفحهٔ مخصوصشان را ساخته‌ایم، اما گوگل صفحهٔ دیگری را رتبه می‌دهد.', array_map(fn (array $row): string => '«'.$row['query'].'» — گوگل: '.$ranking[$row['query']]['path'].'، صفحهٔ هدف: '.$row['landing_path'], array_slice($mismatched, 0, 8)), 'صفحهٔ هدف را تقویت کنید (عنوان، توضیحات و لینک داخلی به آن)، نه صفحه‌ای را که اکنون رتبه گرفته است.');
        }

        $byType = [];

        foreach ($snapshot->dataset('pages') as $row) {
            $byType[$row['type'] ?? 'other'] = ($byType[$row['type'] ?? 'other'] ?? 0) + $row['impressions_after'];
        }

        arsort($byType);

        if ($byType !== []) {
            $total = max(1, array_sum($byType));
            $findings[] = $this->finding('info', 'سهم هر نوع صفحه از نمایش', 'کدام بخش سایت در گوگل دیده می‌شود.', array_map(fn (string $type, int $impressions): string => (self::PAGE_TYPE_LABELS[$type] ?? $type).': '.SearchConsoleFormat::number($impressions).' نمایش ('.SearchConsoleFormat::percent($impressions / $total).')', array_keys($byType), array_values($byType)));
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function indexing(SearchConsoleSnapshot $snapshot): array
    {
        $inspections = $snapshot->dataset('inspections');
        $findings = [];
        $lines = fn (array $rows, callable $line): array => array_map($line, array_slice(array_values($rows), 0, 10));

        $notIndexed = array_filter($inspections, fn (array $row): bool => ($row['verdict'] ?? null) !== null && $row['verdict'] !== 'PASS');
        $findings[] = $notIndexed === []
            ? $this->finding('success', 'همهٔ صفحه‌های بررسی‌شده ایندکس‌اند', SearchConsoleFormat::number(count($inspections)).' صفحه با URL Inspection بررسی شد.')
            : $this->finding('danger', 'ایندکس‌نشده: '.SearchConsoleFormat::number(count($notIndexed)).' از '.SearchConsoleFormat::number(count($inspections)), 'وضعیت هر صفحه همان است که گوگل گزارش می‌دهد.', $lines($notIndexed, fn (array $row): string => $row['path'].' — '.($row['coverage_state'] ?? $row['verdict'])), 'برای «Discovered – currently not indexed» لینک داخلی به صفحه بدهید؛ برای «Crawled – currently not indexed» محتوای صفحه را کامل و یکتا کنید.');

        $canonical = array_filter($inspections, fn (array $row): bool => (bool) ($row['canonical_mismatch'] ?? false));

        if ($canonical !== []) {
            $findings[] = $this->finding('warning', 'canonical انتخابی گوگل با ما فرق دارد: '.SearchConsoleFormat::number(count($canonical)), 'گوگل نشانی دیگری را نسخهٔ اصلی می‌داند.', $lines($canonical, fn (array $row): string => $row['path'].' — گوگل: '.$row['google_canonical']), 'محتوای تکراری بین این دو نشانی را بررسی کنید؛ تغییر canonical کار توسعه‌دهنده است.');
        }

        $blocked = array_filter($inspections, fn (array $row): bool => ($row['robots_txt_state'] ?? null) === 'DISALLOWED');

        if ($blocked !== []) {
            $findings[] = $this->finding('danger', 'بسته‌شده با robots.txt: '.SearchConsoleFormat::number(count($blocked)), 'گوگل اجازهٔ خزیدن این صفحه‌ها را ندارد.', $lines($blocked, fn (array $row): string => $row['path']));
        }

        $fetchFailed = array_filter($inspections, fn (array $row): bool => ! in_array($row['page_fetch_state'] ?? null, [null, 'SUCCESSFUL', 'PAGE_FETCH_STATE_UNSPECIFIED'], true));

        if ($fetchFailed !== []) {
            $findings[] = $this->finding('danger', 'خطای دریافت صفحه: '.SearchConsoleFormat::number(count($fetchFailed)), 'گوگل هنگام خزیدن نتوانست صفحه را بگیرد.', $lines($fetchFailed, fn (array $row): string => $row['path'].' — '.$row['page_fetch_state']));
        }

        $staleBefore = CarbonImmutable::now()->subDays(self::STALE_CRAWL_DAYS);
        $stale = array_filter($inspections, fn (array $row): bool => ($row['last_crawl_time'] ?? null) !== null && CarbonImmutable::parse($row['last_crawl_time'])->lt($staleBefore));

        if ($stale !== []) {
            $findings[] = $this->finding('info', 'خزیده‌نشده در '.SearchConsoleFormat::number(self::STALE_CRAWL_DAYS).' روز اخیر: '.SearchConsoleFormat::number(count($stale)), 'گوگل مدتی است به این صفحه‌ها سر نزده است.', $lines($stale, fn (array $row): string => $row['path']), 'از صفحه‌های پربازدید به آن‌ها لینک دهید و مطمئن شوید در نقشهٔ سایت هستند.');
        }

        $errors = array_filter($inspections, fn (array $row): bool => isset($row['error']));

        if ($errors !== []) {
            $findings[] = $this->finding('info', 'بررسی‌نشده: '.SearchConsoleFormat::number(count($errors)), 'گوگل به درخواست بررسی این صفحه‌ها پاسخ خطا داد.', $lines($errors, fn (array $row): string => $row['path']));
        }

        foreach ($snapshot->dataset('sitemaps') as $sitemap) {
            if ($sitemap['errors'] > 0 || $sitemap['warnings'] > 0) {
                $findings[] = $this->finding($sitemap['errors'] > 0 ? 'danger' : 'warning', 'نقشهٔ سایت با خطا: '.$sitemap['path'], SearchConsoleFormat::number($sitemap['errors']).' خطا و '.SearchConsoleFormat::number($sitemap['warnings']).' هشدار.', [], 'اگر این نقشه دیگر استفاده نمی‌شود، آن را در Search Console حذف کنید؛ وگرنه خطاهایش را در Search Console ببینید.');
            }
        }

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    public function segments(SearchConsoleSnapshot $snapshot): array
    {
        $findings = $this->lowData($snapshot);
        $devices = array_column($snapshot->dataset('devices'), null, 'device');

        if (isset($devices['MOBILE'], $devices['DESKTOP']) && $devices['MOBILE']['position_after'] !== null && $devices['DESKTOP']['position_after'] !== null) {
            $gap = $devices['MOBILE']['position_after'] - $devices['DESKTOP']['position_after'];
            $findings[] = $this->finding(
                $gap > 3 ? 'warning' : 'info',
                'موبایل در برابر دسکتاپ',
                'جایگاه موبایل '.SearchConsoleFormat::position($devices['MOBILE']['position_after']).' و دسکتاپ '.SearchConsoleFormat::position($devices['DESKTOP']['position_after']).'؛ CTR موبایل '.SearchConsoleFormat::percent($devices['MOBILE']['ctr_after']).' و دسکتاپ '.SearchConsoleFormat::percent($devices['DESKTOP']['ctr_after']).'.',
                [],
                $gap > 3 ? 'جایگاه موبایل بیش از ۳ پله بدتر است: سرعت و تجربهٔ موبایل (Core Web Vitals) را بررسی کنید.' : null,
            );
        }

        $countries = $snapshot->dataset('countries');
        $total = max(1, array_sum(array_column($countries, 'impressions_after')));
        $iran = array_sum(array_column(array_filter($countries, fn (array $row): bool => $row['country'] === 'irn'), 'impressions_after'));

        if ($countries !== []) {
            $findings[] = $this->finding('info', 'سهم ایران از نمایش: '.SearchConsoleFormat::percent($iran / $total), 'بقیه از کشورهای دیگرند (بیشتر ایرانیان خارج از کشور).');
        }

        $appearance = $snapshot->dataset('appearance');
        $findings[] = $appearance === []
            ? $this->finding('info', 'نمایش ویژه در نتایج گوگل نداریم', 'هنوز هیچ نتیجهٔ غنی (مثل قیمت و موجودی محصول) برای هوتانا گزارش نشده است.', [], 'دادهٔ ساخت‌یافتهٔ Product و Offer صفحه‌های محصول را با ابزار ممیزی سئو بررسی کنید.')
            : $this->finding('success', 'نمایش ویژه در نتایج گوگل', 'گونه‌هایی که گوگل برای هوتانا نشان داده است.', array_map(fn (array $row): string => $row['searchAppearance'].': '.SearchConsoleFormat::number($row['impressions']).' نمایش، '.SearchConsoleFormat::number($row['clicks']).' کلیک', $appearance));

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    private function lowData(SearchConsoleSnapshot $snapshot): array
    {
        $impressions = (int) data_get($snapshot->getData(), 'totals.current.impressions', 0);

        return $impressions >= self::LOW_DATA_IMPRESSIONS ? [] : [$this->finding(
            'info',
            'دادهٔ کم: '.SearchConsoleFormat::number($impressions).' نمایش در این دوره',
            'با کمتر از '.SearchConsoleFormat::number(self::LOW_DATA_IMPRESSIONS).' نمایش، تغییرها بیشتر نوسان‌اند تا روند؛ بازهٔ بلندتری انتخاب کنید یا چند هفته صبر کنید.',
        )];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function pageChangeLine(array $row): string
    {
        return ($row['path'] ?? $row['page']).' — '.SearchConsoleFormat::change($row['clicks_change']).' کلیک ('.SearchConsoleFormat::number($row['clicks_before']).' ← '.SearchConsoleFormat::number($row['clicks_after']).')';
    }

    /**
     * @param  'danger'|'warning'|'info'|'success'  $level
     * @param  array<int|string, string>  $items
     * @return Finding
     */
    private function finding(string $level, string $title, string $detail, array $items = [], ?string $action = null): array
    {
        return ['level' => $level, 'title' => $title, 'detail' => $detail, 'items' => array_values($items), 'action' => $action];
    }
}
