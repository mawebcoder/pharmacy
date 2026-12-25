<?php

declare(strict_types=1);

namespace App\Modules\Settings\Filament\Pages;

use App\Modules\Catalog\Filament\Forms\ImageSelect;
use App\Modules\Catalog\Queries\AdminOptions;
use App\Modules\Content\Queries\PageLinks;
use App\Modules\Locations\Queries\CitySearch;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Enums\SocialPlatform;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Rules\IranianMobile;
use App\Modules\Shared\Rules\IranianPostalCode;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\IranMobile;
use App\Modules\Shared\Support\Recaptcha;
use App\Modules\Shipping\Enums\TipaxReferenceType;
use App\Modules\Shipping\Queries\TipaxReferences;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * «تنظیمات فروشگاه» (roadmap D3.6, started in S21; S30 adds the contact details and social links). «جستجو» pins
 * categories and brands to the search panel (owner, 2026-11-15).
 *
 * @property-read Schema $form
 */
final class StoreSettingsPage extends Page
{
    use HasPageShield;

    /** @var array<string, mixed> */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?string $navigationParentItem = AdminNavigation::SYSTEM_STORE;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'تنظیمات فروشگاه';

    protected static ?string $title = 'تنظیمات فروشگاه';

    protected static ?string $slug = 'store-settings';

    public function mount(StoreSettings $settings): void
    {
        $this->form->fill([
            'max_quantity_per_order' => $settings->maxQuantityPerOrder(),
            'free_shipping_threshold' => $settings->freeShippingThreshold(),
            'removal_delay_seconds' => $settings->removalDelaySeconds(),
            'new_badge_days' => $settings->newBadgeDays(),
            'expiry_guarantee_months' => $settings->expiryGuaranteeMonths(),
            'show_out_of_stock' => $settings->showsOutOfStock(),
            'stock_alert_sms' => $settings->sendsStockAlertSms(),
            'stock_alert_button' => $settings->offersStockAlerts(),
            'shipping_flat_rate' => $settings->shippingFlatRate(),
            'shipping_origin_city_id' => $settings->shippingOriginCityId(),
            'shipping_markup_percent' => $settings->shippingMarkupPercent(),
            'shipping_handling_fee' => $settings->shippingHandlingFee(),
            'shipping_estimate_tehran_karaj' => $settings->shippingEstimateTehranKaraj(),
            'shipping_estimate_other_cities' => $settings->shippingEstimateOtherCities(),
            'shipping_box_cost_share_percent' => $settings->shippingBoxCostSharePercent(),
            'low_box_stock_below' => $settings->lowBoxStockBelow(),
            ...array_combine(array_map(fn (string $key): string => 'sender_'.$key, array_keys($settings->shippingSender())), $settings->shippingSender()),
            'tipax_pack_type' => $settings->tipaxCode(StoreSettings::TIPAX_PACK_TYPE) ?? (int) config('shipping.tipax.pricing.pack_type'),
            'tipax_packing_id' => $settings->tipaxCode(StoreSettings::TIPAX_PACKING_ID) ?? (int) config('shipping.tipax.pricing.packing_id'),
            'tipax_content_general_id' => $settings->tipaxCode(StoreSettings::TIPAX_CONTENT_GENERAL_ID) ?? (int) config('shipping.tipax.pricing.content_general_id'),
            'tipax_content_liquid_id' => $settings->tipaxCode(StoreSettings::TIPAX_CONTENT_LIQUID_ID) ?? (int) config('shipping.tipax.pricing.content_liquid_id'),
            'whatsapp_number' => $settings->whatsAppNumber(),
            'telegram_username' => $settings->telegramUsername(),
            'chat_message_product' => $settings->get(StoreSettings::CHAT_MESSAGE_PRODUCT),
            'chat_message_general' => $settings->generalChatMessage(),
            'phone' => $settings->phone(),
            'email' => $settings->email(),
            'address' => $settings->address(),
            'working_hours' => $settings->workingHours(),
            'social_links' => array_map(fn (array $link): array => ['platform' => $link['platform']->value, 'url' => $link['url']], $settings->socialLinks()),
            'search_category_ids' => $settings->searchCategoryIds(),
            'search_brand_ids' => $settings->searchBrandIds(),
            'search_ignored_words' => $settings->searchIgnoredWords(),
            'recaptcha_enabled' => $settings->recaptchaEnabled(),
            'terms_page_id' => $settings->pageId(StoreSettings::TERMS_PAGE_ID),
            'privacy_page_id' => $settings->pageId(StoreSettings::PRIVACY_PAGE_ID),
            'order_notify_mobiles' => implode(', ', $settings->orderNotifyMobiles()),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('سبد خرید')
                    ->columns(2)
                    ->schema([
                        TextInput::make('max_quantity_per_order')
                            ->label('حداکثر تعداد هر کالا در یک سفارش')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(999)
                            ->required()
                            ->helperText('وقتی نه تنوع (SKU) و نه محصول حداکثری تعیین کرده باشد، همین عدد اعمال می‌شود.'),
                        TextInput::make('free_shipping_threshold')
                            ->label('حد ارسال رایگان')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->required()
                            ->helperText('سفارش‌های از این مبلغ به بالا رایگان ارسال می‌شوند؛ صفر یعنی بدون ارسال رایگان. در سبد خرید و نوار اطلاعیه نمایش داده می‌شود.'),
                        TextInput::make('removal_delay_seconds')
                            ->label('مهلت انصراف از حذف کالا (ثانیه)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(StoreSettings::MAX_REMOVAL_DELAY_SECONDS)
                            ->required()
                            ->helperText('با زدن سطل زباله، کالا پس از این چند ثانیه حذف می‌شود و تا آن زمان شمارش معکوس و دکمه «انصراف» نمایش داده می‌شود؛ صفر یعنی حذف فوری.'),
                    ]),
                Section::make('محصولات')
                    ->columns(2)
                    ->schema([
                        TextInput::make('new_badge_days')
                            ->label('مدت برچسب «جدید» (روز)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(StoreSettings::MAX_NEW_BADGE_DAYS)
                            ->required()
                            ->suffix('روز')
                            ->helperText('برچسب «جدید» که روی محصولی روشن شود، این تعداد روز بعد، ساعت ۰۰:۰۰، خودکار خاموش می‌شود.'),
                        TextInput::make('expiry_guarantee_months')
                            ->label('ضمانت تاریخ انقضا (ماه)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(StoreSettings::MAX_EXPIRY_GUARANTEE_MONTHS)
                            ->required()
                            ->suffix('ماه')
                            ->helperText('در صفحه هر محصول: «این کالا با دست‌کم N ماه تا تاریخ انقضا ارسال می‌شود…» و اگر کمتر رسید، مشتری تا ۷ روز پس از تحویل با عکس خبر می‌دهد، کالا پس گرفته می‌شود و به انتخاب مشتری کالای تازه فرستاده یا کل مبلغ برگردانده می‌شود (پس فرستادن کالا برای مشتری رایگان است). متن می‌گوید کالاهای زودمصرف شامل ضمانت نیستند و در صفحه خودشان مشخص شده‌اند. اگر «تضمین اعتبار (ماه)» خود محصول پر باشد، همان عدد به‌جای این نمایش داده می‌شود (۰ یعنی بدون ضمانت)؛ روی کالای زودمصرف نمایش داده نمی‌شود.'),
                        Toggle::make('show_out_of_stock')
                            ->label('نمایش کالاهای ناموجود')
                            ->inline(false)
                            ->helperText('روشن: کالاهای ناموجود در فهرست‌ها و جستجو، آخر فهرست و با دکمه «خبرم کن» نمایش داده می‌شوند. خاموش: فقط کالاهای موجود؛ صفحه خود کالا همچنان باز می‌شود.'),
                        Toggle::make('stock_alert_button')
                            ->label('دکمه «خبرم کن»')
                            ->inline(false)
                            ->helperText('روشن: روی کالاهای ناموجود (کارت محصول و صفحه کالا) دکمه «خبرم کن» نمایش داده می‌شود.'),
                        Toggle::make('stock_alert_sms')
                            ->label('پیامک «خبرم کن»')
                            ->inline(false)
                            ->helperText('روشن: به مشتری‌هایی که «خبرم کن» زده‌اند، وقتی کالا موجود شد پیامک می‌رود و وقتی تخفیف خورد فقط در «اعلان‌ها»ی حسابشان خبر داده می‌شود (پیامک تبلیغاتی فرستاده نمی‌شود).'),
                    ]),
                Section::make('ارسال')
                    ->columns(2)
                    ->schema([
                        Select::make('shipping_origin_city_id')
                            ->label('شهر مبدأ ارسال')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => app(CitySearch::class)->options($search))
                            ->getOptionLabelUsing(fn (int|string $value): ?string => app(CitySearch::class)->label((int) $value))
                            ->helperText('شهر انبار که بسته‌ها از آن ارسال می‌شوند؛ تا انتخاب نشود، هزینه ارسال از تیپاکس گرفته نمی‌شود و «هزینه ارسال ثابت» حساب می‌شود.'),
                        TextInput::make('shipping_markup_percent')
                            ->label('افزایش قیمت ارسال (درصد)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(StoreSettings::MAX_SHIPPING_MARKUP_PERCENT)
                            ->required()
                            ->helperText('این درصد به قیمت تیپاکس اضافه می‌شود، مثلاً برای اختلاف با قیمت باجه، و به مشتری جدا با عنوان «سایر هزینه‌های ارسال» نشان داده می‌شود؛ صفر یعنی همان قیمت تیپاکس.'),
                        TextInput::make('shipping_handling_fee')
                            ->label('هزینه بسته‌بندی و ارسال به تیپاکس')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->required()
                            ->helperText('این مبلغ ثابت برای چسب، پرکننده و رساندن بسته به شعبه تیپاکس به هزینه ارسال هر سفارش اضافه می‌شود (به «هزینه ارسال ثابت» هم) و به مشتری در سطر «بسته‌بندی» نشان داده می‌شود؛ با ارسال رایگان این مبلغ هم رایگان است. صفر یعنی چیزی اضافه نشود.'),
                        TextInput::make('shipping_box_cost_share_percent')
                            ->label('سهم مشتری از قیمت کارتن (درصد)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->helperText('این درصد از آخرین قیمت خرید هر کارتنی که سفارش در آن بسته می‌شود، در همان سطر «بسته‌بندی» به هزینه ارسال اضافه می‌شود. کارتنی که خریدی برایش ثبت نشده، چیزی اضافه نمی‌کند.'),
                        TextInput::make('low_box_stock_below')
                            ->label('هشدار کمبود کارتن (تعداد)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->helperText('هر صبح اگر موجودی کارتنی کمتر از این تعداد باشد، به مدیران کل خبر داده می‌شود. فقط کارتن‌هایی که خرید یا شمارش آن‌ها ثبت شده.'),
                        TextInput::make('shipping_flat_rate')
                            ->label('هزینه ارسال ثابت')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->required()
                            ->helperText('وقتی تیپاکس پاسخ ندهد یا شهر مبدأ انتخاب نشده باشد، همین مبلغ حساب می‌شود؛ بالای حد ارسال رایگان یا با کوپن ارسال رایگان، رایگان است.'),
                        TextInput::make('shipping_estimate_tehran_karaj')
                            ->label('هزینه تقریبی ارسال؛ تهران و کرج')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->required()
                            ->helperText('در صفحه محصول با عنوان «حدود …» نشان داده می‌شود تا مشتری پیش از پرداخت بداند؛ مبلغ دقیق را مرحله پرداخت از تیپاکس می‌گیرد. صفر یعنی مبلغی نشان داده نشود.'),
                        TextInput::make('shipping_estimate_other_cities')
                            ->label('هزینه تقریبی ارسال؛ سایر شهرها')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->required()
                            ->helperText('همان «حدود …» صفحه محصول، برای همه شهرها جز تهران و کرج. صفر یعنی مبلغی نشان داده نشود.'),
                    ]),
                Section::make('فرستنده بسته‌ها')
                    ->description('هنگام ثبت سفارش در تیپاکس («تحویل به حمل») و ثبت مرجوعی به‌عنوان فرستنده (و مقصد مرجوعی) فرستاده می‌شود؛ شهر همان «شهر مبدأ ارسال» است.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('sender_name')->label('نام فرستنده')->maxLength(120),
                        TextInput::make('sender_mobile')->label('موبایل فرستنده')->rules([new IranianMobile])->extraInputAttributes(['dir' => 'ltr']),
                        Textarea::make('sender_address')->label('آدرس کامل انبار')->rows(2)->maxLength(500)->columnSpanFull(),
                        TextInput::make('sender_postal_code')->label('کد پستی')->rules([new IranianPostalCode])->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('sender_latitude')->label('عرض جغرافیایی')->numeric()->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('sender_longitude')->label('طول جغرافیایی')->numeric()->extraInputAttributes(['dir' => 'ltr']),
                    ]),
                Section::make('کدهای تیپاکس')
                    ->description('با هر بسته برای استعلام قیمت به تیپاکس فرستاده می‌شوند. فهرست‌ها هر شب از تیپاکس به‌روز می‌شوند (php artisan tipax:sync-reference)؛ بسته‌بندی و محتوا باید از همان نوع بسته باشند.')
                    ->columns(2)
                    ->schema([
                        Select::make('tipax_pack_type')
                            ->label('نوع بسته')
                            ->options(fn (): array => self::tipaxOptions(TipaxReferenceType::PackType, null, 'pack_type'))
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('tipax_packing_id', null);
                                $set('tipax_content_general_id', null);
                                $set('tipax_content_liquid_id', null);
                            })
                            ->required(),
                        Select::make('tipax_packing_id')
                            ->label('بسته‌بندی')
                            ->options(fn (Get $get): array => self::tipaxOptions(TipaxReferenceType::Packing, (int) $get('tipax_pack_type'), 'packing_id'))
                            ->helperText('ما خودمان بسته‌بندی می‌کنیم: «نیاز به بسته بندی ندارد».')
                            ->required(),
                        Select::make('tipax_content_general_id')
                            ->label('محتوای بسته')
                            ->options(fn (Get $get): array => self::tipaxOptions(TipaxReferenceType::Content, (int) $get('tipax_pack_type'), 'content_general_id'))
                            ->required(),
                        Select::make('tipax_content_liquid_id')
                            ->label('محتوای بسته با کالای مایع یا شکستنی')
                            ->options(fn (Get $get): array => self::tipaxOptions(TipaxReferenceType::Content, (int) $get('tipax_pack_type'), 'content_liquid_id'))
                            ->required(),
                    ]),
                Section::make('اعلان سفارش')
                    ->description('وقتی سفارشی پرداخت می‌شود، به این شماره‌ها پیامک «سفارش جدید» می‌رود؛ خالی یعنی به هیچ‌کس.')
                    ->schema([
                        TextInput::make('order_notify_mobiles')
                            ->label('موبایل‌های مدیران')
                            ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'tel'])
                            ->placeholder('09121234567, 09351234567')
                            ->maxLength(500)
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                foreach (self::mobileList((string) $value) as $mobile) {
                                    if (IranMobile::normalize($mobile) === null) {
                                        $fail('«'.$mobile.'» شماره موبایل نیست.');

                                        return;
                                    }
                                }
                            })
                            ->helperText('شماره‌ها را با ویرگول (,) از هم جدا کنید.'),
                    ]),
                Section::make('اطلاعات تماس')
                    ->description('در پانویس همه صفحه‌ها و صفحه «تماس با ما» نمایش داده می‌شوند؛ خالی یعنی نمایش داده نمی‌شود.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label('تلفن')
                            ->maxLength(30)
                            ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'tel'])
                            ->placeholder('021-12345678')
                            ->regex('/^[0-9۰-۹+\-\s()]+$/u')
                            ->validationMessages(['regex' => 'تلفن فقط عدد، فاصله، «-» و «+» دارد.']),
                        TextInput::make('email')->label('ایمیل')->email()->maxLength(120)->extraInputAttributes(['dir' => 'ltr']),
                        Textarea::make('address')->label('نشانی')->rows(2)->maxLength(300),
                        TextInput::make('working_hours')->label('ساعت پاسخ‌گویی')->maxLength(120)->placeholder('شنبه تا پنجشنبه، ۹ تا ۱۷'),
                    ]),
                Section::make('شبکه‌های اجتماعی')
                    ->description('به ترتیب این فهرست با آیکن در پانویس نمایش داده می‌شوند؛ با کشیدن جابه‌جا کنید.')
                    ->schema([
                        Repeater::make('social_links')
                            ->hiddenLabel()
                            ->columns(2)
                            ->reorderableWithDragAndDrop()
                            ->maxItems(10)
                            ->addActionLabel('افزودن شبکه اجتماعی')
                            ->defaultItems(0)
                            ->schema([
                                Select::make('platform')->label('شبکه')->options(SocialPlatform::options())->required()->distinct(),
                                TextInput::make('url')
                                    ->label('آدرس')
                                    ->url()
                                    ->startsWith(['https://'])
                                    ->maxLength(300)
                                    ->required()
                                    ->extraInputAttributes(['dir' => 'ltr'])
                                    ->placeholder('https://instagram.com/…'),
                            ]),
                    ]),
                Section::make('تماس')
                    ->columns(2)
                    ->schema([
                        TextInput::make('whatsapp_number')
                            ->label('شماره واتساپ پشتیبانی')
                            ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'tel', 'autocomplete' => 'tel'])
                            ->placeholder('09123456789')
                            ->rule(new IranianMobile)
                            ->helperText('«مشاوره» (سربرگ سایت و صفحه محصول) گفت‌وگوی واتساپ را با این شماره باز می‌کند؛ خالی یعنی بدون واتساپ.'),
                        TextInput::make('telegram_username')
                            ->label('نام کاربری تلگرام پشتیبانی')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->prefix('@')
                            ->placeholder('pharmacy_support')
                            ->dehydrateStateUsing(fn (?string $state): string => self::telegramUsername($state))
                            ->rule('nullable')
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (filled($value) && preg_match('/^[A-Za-z][A-Za-z0-9_]{4,31}$/', self::telegramUsername((string) $value)) !== 1) {
                                    $fail('نام کاربری تلگرام ۵ تا ۳۲ حرف انگلیسی، عدد یا _ است و با حرف شروع می‌شود.');
                                }
                            })
                            ->helperText('مثلاً pharmacy_support یا لینک t.me؛ «مشاوره» تلگرام را هم پیشنهاد می‌دهد. خالی یعنی بدون تلگرام.'),
                        Textarea::make('chat_message_product')
                            ->label('پیام پیش‌فرض از صفحه محصول')
                            ->rows(2)
                            ->maxLength(500)
                            ->required()
                            ->helperText('در گفت‌وگو نوشته می‌شود تا مشتری بفرستد. {product} نام محصول، {variant} نوع انتخاب‌شده (در پرانتز؛ اگر نوعی نباشد حذف می‌شود) و {link} لینک صفحه محصول.'),
                        Textarea::make('chat_message_general')
                            ->label('پیام پیش‌فرض عمومی')
                            ->rows(2)
                            ->maxLength(500)
                            ->required()
                            ->helperText('برای «مشاوره» در سربرگ سایت، جایی که محصولی انتخاب نشده است.'),
                    ]),
                Section::make('جستجو')
                    ->description('در پنل جستجوی سایت وقتی کادر خالی است، یا متن جستجو با هیچ دسته‌بندی یا برندی جور نمی‌شود، نمایش داده می‌شوند.')
                    ->columns(2)
                    ->schema([
                        self::shortcutPicker('search_category_ids', 'category', 'دسته‌بندی‌های ثابت در جستجو'),
                        self::shortcutPicker('search_brand_ids', 'brand', 'برندهای ثابت در جستجو'),
                        TagsInput::make('search_ignored_words')
                            ->label('کلمه‌هایی که جستجو نادیده می‌گیرد')
                            ->placeholder('کلمه را بنویسید و Enter بزنید')
                            ->helperText('مثل «قیمت» یا «خرید»: «قیمت کرم سینره» همان «کرم سینره» جستجو می‌شود. جستجویی که فقط از این کلمه‌ها باشد دست نمی‌خورد.')
                            ->columnSpanFull(),
                    ]),
                Section::make('صفحه‌های قوانین')
                    ->description('صفحه‌هایی که زیر فرم ورود به آن‌ها لینک داده می‌شود: «ورود شما به معنای پذیرش قوانین و مقررات و حریم خصوصی است». صفحه‌ها را در «صفحه‌ها» بسازید.')
                    ->columns(2)
                    ->schema([
                        self::pagePicker('terms_page_id', 'قوانین و مقررات', 'terms'),
                        self::pagePicker('privacy_page_id', 'حریم خصوصی', 'privacy'),
                    ]),
                Section::make('امنیت')
                    ->schema([
                        Toggle::make('recaptcha_enabled')
                            ->label('reCAPTCHA گوگل')
                            ->inline(false)
                            ->helperText(fn (): string => 'بررسی نامرئی ربات‌ها در درخواست کد ورود، «تماس با ما» و «پیگیری سفارش». '.(app(Recaptcha::class)->hasKeys()
                                ? 'کلیدها در فایل .env ثبت شده‌اند.'
                                : 'کلیدهای GOOGLE_RECAPTCHA_SITE_KEY و GOOGLE_RECAPTCHA_SECRET_KEY هنوز در فایل .env ثبت نشده‌اند؛ تا ثبت نشوند روشن‌کردن اثری ندارد.')),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([Action::make('save')->label('ذخیره')->submit('save')])->key('form-actions'),
                ]),
        ]);
    }

    public function save(SaveStoreSettings $saveSettings): void
    {
        $data = $this->form->getState();

        $saveSettings([
            StoreSettings::MAX_QUANTITY_PER_ORDER => (int) $data['max_quantity_per_order'],
            StoreSettings::FREE_SHIPPING_THRESHOLD => (int) $data['free_shipping_threshold'],
            StoreSettings::REMOVAL_DELAY_SECONDS => (int) $data['removal_delay_seconds'],
            StoreSettings::NEW_BADGE_DAYS => (int) $data['new_badge_days'],
            StoreSettings::EXPIRY_GUARANTEE_MONTHS => (int) $data['expiry_guarantee_months'],
            StoreSettings::SHOW_OUT_OF_STOCK => (bool) ($data['show_out_of_stock'] ?? false),
            StoreSettings::STOCK_ALERT_SMS => (bool) ($data['stock_alert_sms'] ?? false),
            StoreSettings::STOCK_ALERT_BUTTON => (bool) ($data['stock_alert_button'] ?? false),
            StoreSettings::SHIPPING_FLAT_RATE => (int) $data['shipping_flat_rate'],
            StoreSettings::SHIPPING_ORIGIN_CITY_ID => (int) ($data['shipping_origin_city_id'] ?? 0),
            StoreSettings::SHIPPING_MARKUP_PERCENT => (int) $data['shipping_markup_percent'],
            StoreSettings::SHIPPING_HANDLING_FEE => (int) $data['shipping_handling_fee'],
            StoreSettings::SHIPPING_ESTIMATE_TEHRAN_KARAJ => (int) $data['shipping_estimate_tehran_karaj'],
            StoreSettings::SHIPPING_ESTIMATE_OTHER_CITIES => (int) $data['shipping_estimate_other_cities'],
            StoreSettings::SHIPPING_BOX_COST_SHARE_PERCENT => (int) $data['shipping_box_cost_share_percent'],
            StoreSettings::SHIPPING_LOW_BOX_STOCK_BELOW => (int) $data['low_box_stock_below'],
            StoreSettings::SHIPPING_SENDER_NAME => trim(strip_tags((string) ($data['sender_name'] ?? ''))),
            StoreSettings::SHIPPING_SENDER_MOBILE => IranMobile::normalize((string) ($data['sender_mobile'] ?? '')) ?? '',
            StoreSettings::SHIPPING_SENDER_ADDRESS => trim(strip_tags((string) ($data['sender_address'] ?? ''))),
            StoreSettings::SHIPPING_SENDER_POSTAL_CODE => trim((string) ($data['sender_postal_code'] ?? '')),
            StoreSettings::SHIPPING_SENDER_LATITUDE => trim((string) ($data['sender_latitude'] ?? '')),
            StoreSettings::SHIPPING_SENDER_LONGITUDE => trim((string) ($data['sender_longitude'] ?? '')),
            StoreSettings::TIPAX_PACK_TYPE => (int) $data['tipax_pack_type'],
            StoreSettings::TIPAX_PACKING_ID => (int) $data['tipax_packing_id'],
            StoreSettings::TIPAX_CONTENT_GENERAL_ID => (int) $data['tipax_content_general_id'],
            StoreSettings::TIPAX_CONTENT_LIQUID_ID => (int) $data['tipax_content_liquid_id'],
            StoreSettings::WHATSAPP_NUMBER => IranMobile::normalize((string) ($data['whatsapp_number'] ?? '')) ?? '',
            StoreSettings::TELEGRAM_USERNAME => (string) ($data['telegram_username'] ?? ''),
            StoreSettings::CHAT_MESSAGE_PRODUCT => trim((string) $data['chat_message_product']),
            StoreSettings::CHAT_MESSAGE_GENERAL => trim((string) $data['chat_message_general']),
            StoreSettings::PHONE => trim((string) ($data['phone'] ?? '')),
            StoreSettings::EMAIL => mb_strtolower(trim((string) ($data['email'] ?? ''))),
            StoreSettings::ADDRESS => trim(strip_tags((string) ($data['address'] ?? ''))),
            StoreSettings::WORKING_HOURS => trim(strip_tags((string) ($data['working_hours'] ?? ''))),
            StoreSettings::SOCIAL_LINKS => array_values(array_map(
                fn (array $link): array => ['platform' => (string) $link['platform'], 'url' => trim((string) $link['url'])],
                (array) ($data['social_links'] ?? []),
            )),
            StoreSettings::SEARCH_CATEGORY_IDS => array_values(array_map(intval(...), (array) ($data['search_category_ids'] ?? []))),
            StoreSettings::SEARCH_BRAND_IDS => array_values(array_map(intval(...), (array) ($data['search_brand_ids'] ?? []))),
            StoreSettings::RECAPTCHA_ENABLED => (bool) ($data['recaptcha_enabled'] ?? false),
            StoreSettings::TERMS_PAGE_ID => filled($data['terms_page_id'] ?? null) ? (int) $data['terms_page_id'] : null,
            StoreSettings::PRIVACY_PAGE_ID => filled($data['privacy_page_id'] ?? null) ? (int) $data['privacy_page_id'] : null,
            StoreSettings::ORDER_NOTIFY_MOBILES => array_values(array_unique(array_filter(array_map(
                fn (string $mobile): ?string => IranMobile::normalize($mobile),
                self::mobileList((string) ($data['order_notify_mobiles'] ?? '')),
            )))),
            StoreSettings::SEARCH_IGNORED_WORDS => array_values(array_unique(array_filter(array_map(fn (mixed $word): string => trim(strip_tags((string) $word)), (array) ($data['search_ignored_words'] ?? [])), fn (string $word): bool => $word !== ''))),
        ]);

        Notification::make()->success()->title('تنظیمات ذخیره شد.')->send();
    }

    /**
     * A Tipax list for a dropdown (S33); before the first `tipax:sync-reference` only the .env default
     * (shipping.tipax.pricing.{$defaultKey}), so the page can always be saved.
     *
     * @return array<int, string>
     */
    private static function tipaxOptions(TipaxReferenceType $type, ?int $packType, string $defaultKey): array
    {
        $options = app(TipaxReferences::class)->options($type, $packType);
        $default = (int) config('shipping.tipax.pricing.'.$defaultKey);

        return $options !== [] ? $options : [$default => 'پیش‌فرض ('.$default.')'];
    }

    /**
     * A static page the sign-in page links to (owner, 2026-12-03). Left empty, the page with the slug $slug is used.
     */
    private static function pagePicker(string $field, string $label, string $slug): Select
    {
        return Select::make($field)
            ->label($label)
            ->options(fn (): array => app(PageLinks::class)->options())
            ->searchable()
            ->placeholder('صفحه با نشانی «'.$slug.'»')
            ->helperText('خالی: صفحه‌ای که نشانی‌اش «'.$slug.'» است. صفحهٔ پیش‌نویس لینک نمی‌شود.');
    }

    /**
     * Pinned categories or brands for the search panel (owner, 2026-11-15): round images, in the order picked.
     */
    private static function shortcutPicker(string $field, string $type, string $label): Select
    {
        $options = app(AdminOptions::class);

        return ImageSelect::images(Select::make($field), $type, fn (): array => $options->names($type))
            ->label($label)
            ->multiple()
            ->maxItems(StoreSettings::MAX_SEARCH_SHORTCUTS)
            ->helperText('حداکثر ۸ مورد، به ترتیبی که انتخاب می‌کنید؛ موارد غیرفعال نمایش داده نمی‌شوند.');
    }

    /**
     * «0912…, 0935…» → each number as typed; Persian «،» and «;» separate too.
     *
     * @return list<string>
     */
    private static function mobileList(string $input): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/[,،;\n]+/u', $input) ?: []), fn (string $mobile): bool => $mobile !== ''));
    }

    /**
     * «@name», «t.me/name» or «https://t.me/name» → «name».
     */
    private static function telegramUsername(?string $input): string
    {
        return (string) preg_replace('~^(?:https?://)?(?:t\.me/|telegram\.me/)?@?~i', '', trim((string) $input));
    }
}
