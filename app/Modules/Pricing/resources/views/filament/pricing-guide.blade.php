{{--
    «راهنمای قیمت‌گذاری» (roadmap D3.2; prices table, owner 2026-12-17): how a SKU's box and selling prices, the
    discount between them, the purchase document and commission work, for admins.
    Styled inline (the admin panel has no custom theme build); colours are translucent so they read in light and
    dark mode. Keep the numbers in the examples consistent with CalculateVariantPrice.
--}}
@php
    $card = 'border: 1px solid rgba(127,127,127,.25); border-radius: 0.75rem; padding: 1.25rem 1.5rem; margin-bottom: 1.25rem;';
    $h2 = 'font-size: 1.15rem; font-weight: 700; margin: 0 0 0.75rem;';
    $h3 = 'font-size: 1rem; font-weight: 700; margin: 1rem 0 0.5rem;';
    $p = 'margin: 0.5rem 0; line-height: 1.9;';
    $table = 'width: 100%; border-collapse: collapse; font-size: 0.9rem; margin: 0.75rem 0;';
    $th = 'text-align: start; padding: 0.5rem 0.75rem; border-bottom: 1px solid rgba(127,127,127,.35); font-weight: 700; white-space: nowrap;';
    $td = 'padding: 0.5rem 0.75rem; border-bottom: 1px solid rgba(127,127,127,.15); vertical-align: top;';
    $formula = 'direction: rtl; background: rgba(13,148,136,.08); border: 1px solid rgba(13,148,136,.3); border-radius: 0.5rem; padding: 0.75rem 1rem; margin: 0.75rem 0; font-weight: 600; line-height: 2;';
    $note = 'background: rgba(234,179,8,.10); border: 1px solid rgba(234,179,8,.35); border-radius: 0.5rem; padding: 0.75rem 1rem; margin: 0.75rem 0; line-height: 1.9;';
    $tag = 'display: inline-block; padding: 0 0.5rem; border-radius: 9999px; background: rgba(13,148,136,.15); font-size: 0.8rem; font-weight: 600;';
    $link = 'color: rgb(13,148,136); font-weight: 600; text-decoration: underline;';

    $sections = [
        'summary' => 'در یک نگاه',
        'terms' => 'تعریف‌ها',
        'prices' => 'جدول قیمت‌ها',
        'enter' => 'وارد کردن قیمت',
        'stock' => 'موجودی خودکار',
        'haraj' => 'حراج و پیشنهاد لحظه‌ای',
        'purchase' => 'سند خرید: تأمین‌کننده و قیمت خرید',
        'commission' => 'کمیسیون و سود',
        'history' => 'تاریخچه قیمت و سفارش‌ها',
        'where' => 'هر چیز را کجا تنظیم کنم',
        'faq' => 'پرسش‌های رایج',
    ];
@endphp

<x-filament-panels::page>
    <div style="max-width: 60rem; line-height: 1.9;">

        <nav aria-label="فهرست راهنما" style="{{ $card }}">
            <div style="{{ $h2 }}">فهرست</div>
            <ol style="list-style: decimal; margin: 0; padding-inline-start: 1.25rem; columns: 2; column-gap: 2rem;">
                @foreach ($sections as $id => $title)
                    <li style="margin: 0.15rem 0;"><a href="#{{ $id }}" style="{{ $link }}">{{ $title }}</a></li>
                @endforeach
            </ol>
        </nav>

        <section id="summary" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۱. در یک نگاه</h2>
            <ol style="list-style: decimal; padding-inline-start: 1.25rem; margin: 0.5rem 0;">
                <li>برای هر تنوع (SKU) <strong>قیمت روی جعبه</strong> و <strong>قیمت فروش</strong> را وارد می‌کنید (یا درصد تخفیف را تا قیمت فروش پر شود).</li>
                <li><strong>تخفیف</strong> = روی جعبه منهای قیمت فروش؛ خودکار حساب می‌شود.</li>
                <li>هر تغییر یک <strong>رکورد قیمت</strong> تازه می‌سازد؛ آخرین رکورد قیمت سایت است.</li>
                <li>سایت قیمت روی جعبه را خط‌خورده و قیمت فروش را به‌عنوان قیمت نشان می‌دهد.</li>
                <li>تنوع به هیچ تأمین‌کننده‌ای وصل نیست. پس از سفارش، در <strong>سند خرید</strong> تأمین‌کننده و قیمت خرید هر ردیف ثبت می‌شود.</li>
                <li><strong>کمیسیون</strong> هر واحد، هر SKU و هر سفارش از سند خرید حساب و ثبت می‌شود.</li>
            </ol>
        </section>

        <section id="terms" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۲. تعریف‌ها</h2>
            <table style="{{ $table }}">
                <thead><tr><th style="{{ $th }}">اصطلاح</th><th style="{{ $th }}">معنی</th></tr></thead>
                <tbody>
                    @foreach ([
                        ['تنوع (SKU)', 'واحد قابل فروش یک محصول، مثلاً «کرم اوره ۵۰ میلی‌لیتر». قیمت و موجودی برای هر تنوع جدا است.'],
                        ['قیمت روی جعبه', 'قیمت مصرف‌کننده که روی بسته چاپ شده است؛ در سایت خط‌خورده نمایش داده می‌شود. برای دارو الزامی است.'],
                        ['قیمت فروش', 'قیمتی که مشتری می‌پردازد (اگر حراج یا پیشنهاد لحظه‌ای نباشد). هرگز بیشتر از قیمت روی جعبه نیست.'],
                        ['تخفیف', 'قیمت روی جعبه منهای قیمت فروش؛ وارد نمی‌شود و خودکار حساب می‌شود.'],
                        ['درصد حراج', 'تخفیف موقتی روی قیمت فروش، برای همه تنوع‌های محصول یا یک تنوع.'],
                        ['پیشنهاد لحظه‌ای', 'قیمت ویژه یک تنوع برای مدتی معین.'],
                        ['سند خرید', 'برای هر سفارش: هر ردیف تأمین‌کننده، تعداد و قیمت خرید واحدی که واقعاً پرداخت شد.'],
                        ['کمیسیون', 'سود ما از هر واحد: پرداختی مشتری برای یک واحد منهای قیمت خرید همان واحد در سند خرید.'],
                        ['رکورد قیمت', 'یک ردیف تاریخچه: روی جعبه، قیمت فروش، تخفیف و حراج یک لحظه.'],
                    ] as [$term, $meaning])
                        <tr><td style="{{ $td }} font-weight: 700; white-space: nowrap;">{{ $term }}</td><td style="{{ $td }}">{{ $meaning }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section id="prices" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۳. جدول قیمت‌ها</h2>
            <div style="{{ $formula }}">
                تخفیف = قیمت روی جعبه − قیمت فروش (خودکار)<br>
                هر تغییر ← رکورد تازه؛ آخرین رکورد ← قیمت سایت
            </div>
            <table style="{{ $table }}">
                <thead><tr><th style="{{ $th }}">زمان</th><th style="{{ $th }}">روی جعبه</th><th style="{{ $th }}">قیمت فروش</th><th style="{{ $th }}">تخفیف</th></tr></thead>
                <tbody>
                    <tr><td style="{{ $td }}">۱ آذر</td><td style="{{ $td }}">۱٬۰۰۰٬۰۰۰</td><td style="{{ $td }}">۱٬۰۰۰٬۰۰۰</td><td style="{{ $td }}">—</td></tr>
                    <tr><td style="{{ $td }}">۱۰ آذر</td><td style="{{ $td }}">۱٬۰۰۰٬۰۰۰</td><td style="{{ $td }}">۸۸۰٬۰۰۰</td><td style="{{ $td }}">۱۲۰٬۰۰۰ (۱۲٪)</td></tr>
                    <tr><td style="{{ $td }}">۲۰ آذر <span style="{{ $tag }}">فعلی</span></td><td style="{{ $td }}">۱٬۱۰۰٬۰۰۰</td><td style="{{ $td }}">۹۶۸٬۰۰۰</td><td style="{{ $td }}">۱۳۲٬۰۰۰ (۱۲٪)</td></tr>
                </tbody>
            </table>
        </section>

        <section id="enter" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۴. وارد کردن قیمت</h2>
            <p style="{{ $p }}">در فرم تنوع (محصول ← جدول تنوع‌ها ← ویرایش)، بخش «قیمت»:</p>
            <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0.5rem 0;">
                <li><strong>قیمت روی جعبه</strong> و <strong>قیمت فروش</strong> را وارد کنید؛ درصد تخفیف خودکار پر می‌شود.</li>
                <li>یا <strong>درصد تخفیف</strong> را بنویسید تا قیمت فروش پر شود: روی جعبه منهای درصد، گرد به پایین تا ۱٬۰۰۰ تومان (مثلاً ۹۸۷٬۶۰۰ با ۱۰٪ ← ۸۸۸٬۰۰۰).</li>
                <li>قیمت فروش خالی یعنی همان قیمت روی جعبه. قیمت فروش بیشتر از روی جعبه پذیرفته نمی‌شود.</li>
            </ul>
        </section>

        <section id="stock" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۵. موجودی خودکار</h2>
            <p style="{{ $p }}">تنوعی که قیمت روی جعبه دارد «موجود» است و بدون آن «ناموجود». «ناموجود (دستی)» در جدول تنوع‌ها یا صفحه محصول، تنوع را تا «بازگرداندن موجودی» ناموجود نگه می‌دارد. اگر SKU پیش‌فرض محصول ناموجود شود، اولین تنوع موجود جای آن را در کارت محصول و جستجو می‌گیرد.</p>
        </section>

        <section id="haraj" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۶. حراج و پیشنهاد لحظه‌ای</h2>
            <p style="{{ $p }}"><strong>حراج درصدی است</strong> و روی قیمت فروش اعمال می‌شود: قیمت حراج = قیمت فروش منهای درصد حراج، گرد به پایین تا یک تومان. درصد روی محصول برای همه تنوع‌ها است و هر تنوع می‌تواند درصد خودش را داشته باشد (خالی: درصد محصول؛ ۰: بدون حراج). مثال: قیمت فروش ۸۸۰٬۰۰۰ و حراج ۵٪ ← ۸۳۶٬۰۰۰.</p>
            <p style="{{ $p }}">در «فروش ← پیشنهادهای لحظه‌ای» برای یک تنوع قیمت پیشنهاد، بازه زمانی و سقف تعداد (اختیاری) تعیین می‌شود. تا وقتی پیشنهاد فعال است، مشتری قیمت پیشنهاد را می‌پردازد؛ بعد قیمت عادی خودکار برمی‌گردد.</p>
        </section>

        <section id="purchase" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۷. سند خرید: تأمین‌کننده و قیمت خرید</h2>
            <p style="{{ $p }}">تنوع‌ها به تأمین‌کننده وصل نیستند. برای هر سفارش یک <strong>سند خرید</strong> باز می‌شود و برای هر قلم، ردیف یا ردیف‌هایی با <strong>تأمین‌کننده</strong>، <strong>تعداد</strong> و <strong>قیمت خرید واحد</strong> (آنچه واقعاً پرداخت شد) ثبت می‌شود. یک قلم می‌تواند از چند تأمین‌کننده خریده شود.</p>
            <div style="{{ $note }}"><strong>قیمت خرید همیشه کمتر از قیمت روی جعبه است:</strong> قیمت خرید برابر یا بیشتر از روی جعبه پذیرفته نمی‌شود (معمولاً اشتباه تایپ است). قیمت روی جعبه کنار هر قیمت خرید نمایش داده می‌شود.</div>
            <p style="{{ $p }}">وقتی همه تعداد همه اقلام ردیف دارند، سند «ثبت‌شده» می‌شود و عددهای کمیسیون نهایی‌اند. ردیف‌ها تا ۴۸ ساعت پس از ثبت قابل تغییرند.</p>
        </section>

        <section id="commission" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۸. کمیسیون و سود</h2>
            <p style="{{ $p }}">کمیسیون تعیین نمی‌شود؛ پس از هر تغییر در سند خرید حساب و ثبت می‌شود تا در داشبورد برای هر بازه زمانی جمع زده شود:</p>
            <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0.5rem 0;">
                <li><strong>هر ردیف (هر واحد):</strong> کمیسیون هر واحد = پرداختی مشتری برای یک واحد (بعد از حراج و کد تخفیف) منهای قیمت خرید واحد؛ درصد = کمیسیون هر واحد ÷ قیمت خرید. سود ردیف = کمیسیون هر واحد × تعداد حساب‌شده (تعداد منهای کسری).</li>
                <li><strong>هر SKU در سفارش:</strong> جمع سود ردیف‌های آن؛ درصد = سود ÷ هزینه خرید واحدهای حساب‌شده.</li>
                <li><strong>هر سفارش:</strong> جمع سود همه SKUها؛ درصد = سود ÷ هزینه خرید واحدهای حساب‌شده.</li>
            </ul>
            <table style="{{ $table }}">
                <thead><tr><th style="{{ $th }}">ردیف سند</th><th style="{{ $th }}">تعداد</th><th style="{{ $th }}">قیمت خرید واحد</th><th style="{{ $th }}">کمیسیون هر واحد</th><th style="{{ $th }}">سود ردیف</th></tr></thead>
                <tbody>
                    <tr><td style="{{ $td }}">البرز</td><td style="{{ $td }}">۲</td><td style="{{ $td }}">۷۹۰٬۰۰۰</td><td style="{{ $td }}">۹۰٬۰۰۰ (۱۱٫۳۹٪)</td><td style="{{ $td }}">۱۸۰٬۰۰۰</td></tr>
                    <tr><td style="{{ $td }}">سینا</td><td style="{{ $td }}">۱</td><td style="{{ $td }}">۸۰۰٬۰۰۰</td><td style="{{ $td }}">۸۰٬۰۰۰ (۱۰٪)</td><td style="{{ $td }}">۸۰٬۰۰۰</td></tr>
                    <tr><td style="{{ $td }} font-weight: 700;">این SKU</td><td style="{{ $td }}">۳</td><td style="{{ $td }}">۲٬۳۸۰٬۰۰۰ (جمع)</td><td style="{{ $td }}">۱۰٫۹۲٪</td><td style="{{ $td }} font-weight: 700;">۲۶۰٬۰۰۰</td></tr>
                </tbody>
            </table>
            <p style="{{ $p }}">مشتری برای هر واحد ۸۸۰٬۰۰۰ تومان پرداخته است. صفحه سفارش و صفحه سند خرید کمیسیون هر واحد هر ردیف و درصد کمیسیون هر SKU و کل سفارش را نشان می‌دهند.</p>
        </section>

        <section id="history" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۹. تاریخچه قیمت و سفارش‌ها</h2>
            <p style="{{ $p }}">تاریخچه قیمت هر تنوع در فرم ویرایش همان تنوع است. وقتی مشتری سفارش می‌دهد، هر قلم قیمت روی جعبه، قیمت فروش، حراج و قیمت پرداختی همان لحظه را کپی می‌کند؛ پس تغییرهای بعدی قیمت، سفارش‌های گذشته را تغییر نمی‌دهد.</p>
        </section>

        <section id="where" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۱۰. هر چیز را کجا تنظیم کنم</h2>
            <table style="{{ $table }}">
                <thead><tr><th style="{{ $th }}">می‌خواهم…</th><th style="{{ $th }}">کجا</th></tr></thead>
                <tbody>
                    <tr><td style="{{ $td }}">قیمت روی جعبه، قیمت فروش یا حراج یک تنوع را عوض کنم</td><td style="{{ $td }}">محصول ← جدول تنوع‌ها ← ویرایش تنوع</td></tr>
                    <tr><td style="{{ $td }}">حراج همه تنوع‌های یک محصول را تعیین کنم</td><td style="{{ $td }}">فرم محصول ← «تخفیف حراج»</td></tr>
                    <tr><td style="{{ $td }}">تأمین‌کننده جدید تعریف کنم</td><td style="{{ $td }}">@if ($providersUrl)<a href="{{ $providersUrl }}" style="{{ $link }}">قیمت‌گذاری ← تأمین‌کنندگان</a>@else قیمت‌گذاری ← تأمین‌کنندگان @endif</td></tr>
                    <tr><td style="{{ $td }}">تأمین‌کننده و قیمت خرید یک سفارش را ثبت کنم</td><td style="{{ $td }}">صفحه سفارش ← «ثبت سند خرید»، یا «اسناد خرید»</td></tr>
                    <tr><td style="{{ $td }}">کمیسیون و سود یک سفارش را ببینم</td><td style="{{ $td }}">صفحه سفارش، یا «اسناد خرید» ← سند همان سفارش</td></tr>
                </tbody>
            </table>
        </section>

        <section id="faq" style="{{ $card }}">
            <h2 style="{{ $h2 }}">۱۱. پرسش‌های رایج</h2>
            @foreach ([
                ['چرا تنوع «ناموجود» است؟', 'قیمت روی جعبه ندارد، یا «ناموجود (دستی)» شده است.'],
                ['چرا قیمت فروش را نمی‌پذیرد؟', 'قیمت فروش نمی‌تواند از قیمت روی جعبه بیشتر باشد.'],
                ['چرا قیمت خرید را در سند خرید نمی‌پذیرد؟', 'قیمت خرید باید کمتر از قیمت روی جعبه باشد؛ برابر یا بیشتر، معمولاً اشتباه تایپ است.'],
                ['تخفیف را کجا وارد کنم؟', 'تخفیف وارد نمی‌شود: روی جعبه منهای قیمت فروش است. در فرم تنوع می‌توانید درصد بنویسید تا قیمت فروش پر شود.'],
                ['کمیسیون را کجا تعیین کنم؟', 'تعیین نمی‌شود؛ از سند خرید برای هر واحد، هر SKU و هر سفارش حساب می‌شود.'],
            ] as [$question, $answer])
                <h3 style="{{ $h3 }}">{{ $question }}</h3>
                <p style="{{ $p }}">{{ $answer }}</p>
            @endforeach
        </section>
    </div>
</x-filament-panels::page>
