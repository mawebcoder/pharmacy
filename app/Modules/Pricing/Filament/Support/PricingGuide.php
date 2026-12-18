<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Filament\Support;

use Filament\Schemas\Components\Callout;
use Illuminate\Support\HtmlString;

/**
 * The Persian guide box that explains pricing where admins set it, the SKU form (roadmap D3.2; prices table, owner
 * 2026-12-17), with a worked example.
 */
final class PricingGuide
{
    public static function skuForm(): Callout
    {
        return self::callout('قیمت‌ها چطور کار می‌کنند', [
            '<strong>جدول قیمت‌ها:</strong> هر تنوع دو قیمت دارد: <strong>قیمت روی جعبه</strong> (در سایت خط‌خورده) و <strong>قیمت فروش</strong> (آنچه مشتری می‌پردازد). <strong>تخفیف</strong> = روی جعبه منهای قیمت فروش و خودکار حساب می‌شود. هر تغییر یک رکورد تازه در تاریخچه قیمت می‌سازد و آخرین رکورد قیمت سایت است.',
            '<strong>وارد کردن:</strong> قیمت روی جعبه و قیمت فروش را وارد کنید؛ یا به‌جای قیمت فروش درصد تخفیف را بنویسید تا قیمت فروش پر شود (گرد به پایین تا ۱٬۰۰۰ تومان). قیمت فروش خالی یعنی همان قیمت روی جعبه. قیمت فروش نمی‌تواند از قیمت روی جعبه بیشتر باشد.',
            '<strong>موجودی:</strong> خودکار است: با قیمت روی جعبه «موجود»، بدون آن «ناموجود». «ناموجود (دستی)» از جدول تنوع‌ها همیشه مقدم است.',
            '<strong>حراج درصدی است:</strong> قیمت حراج = قیمت فروش منهای درصد حراج، گرد شده به پایین تا یک تومان. درصد روی <strong>محصول</strong> برای همه تنوع‌ها است و هر تنوع می‌تواند درصد خودش را داشته باشد (خالی: درصد محصول؛ ۰: بدون حراج برای همان تنوع).',
            '<strong>مثال:</strong> روی جعبه ۱٬۰۰۰٬۰۰۰ تومان و قیمت فروش ۸۸۰٬۰۰۰ ← تخفیف ۱۲۰٬۰۰۰ تومان (۱۲٪). با حراج ۵٪ مشتری ۸۳۶٬۰۰۰ می‌پردازد.',
            '<strong>تأمین‌کننده و کمیسیون:</strong> تنوع به هیچ تأمین‌کننده‌ای وصل نیست. تأمین‌کننده و قیمت خرید فقط در سند خرید هر سفارش ثبت می‌شوند (قیمت خرید کمتر از قیمت روی جعبه) و کمیسیون هر واحد، هر SKU و هر سفارش از همان سند حساب می‌شود.',
            '<strong>پیشنهاد لحظه‌ای:</strong> تا وقتی پیشنهاد فعال است، قیمت پیشنهاد جای قیمت حراج و فروش را می‌گیرد.',
            '<strong>زودمصرف:</strong> روی همین تنوع روشن می‌شود و تاریخ انقضا لازم است؛ نشان «زودمصرف» و تاریخ روی سایت نمایش داده می‌شود.',
        ]);
    }

    /**
     * @param  list<string>  $paragraphs  trusted HTML
     */
    private static function callout(string $title, array $paragraphs): Callout
    {
        $html = '';

        foreach ($paragraphs as $index => $paragraph) {
            $html .= '<p style="margin-top: '.($index === 0 ? '0' : '0.5rem').'">'.$paragraph.'</p>';
        }

        return Callout::make($title)->info()->description(new HtmlString($html));
    }
}
