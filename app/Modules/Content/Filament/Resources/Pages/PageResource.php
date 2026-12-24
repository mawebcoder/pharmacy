<?php

declare(strict_types=1);

namespace App\Modules\Content\Filament\Resources\Pages;

use App\Modules\Catalog\Queries\AdminOptions;
use App\Modules\Catalog\Queries\CatalogLinks;
use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Enums\PageType;
use App\Modules\Content\Filament\Resources\Pages\Pages\CreatePage;
use App\Modules\Content\Filament\Resources\Pages\Pages\EditPage;
use App\Modules\Content\Filament\Resources\Pages\Pages\ListPages;
use App\Modules\Content\Http\Requests\SavePageRequest;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\ArticleBody;
use App\Modules\Content\Support\PageContent;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\PersianSlug;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Static pages («صفحه‌های ثابت», roadmap D3.6, S29): title, address under /pages/, rich-editor body (images on the
 * default filesystem disk), active switch and SEO fields. Banners can link to a page. A page of type «مقاله / راهنما»
 * also gets its publish date, reviewer line, reading time, hub and featured products (owner, 2026-12-15); a plain page's form is as
 * before.
 */
final class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    protected static ?string $navigationParentItem = AdminNavigation::CONTENT_PAGES;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'صفحه ثابت';

    protected static ?string $pluralModelLabel = 'صفحه‌های ثابت';

    protected static ?string $recordTitleAttribute = Page::COLUMN_TITLE;

    public static function form(Schema $schema): Schema
    {
        $rules = static fn (string $column, ?Model $record): array => SavePageRequest::baseRules($record instanceof Page ? $record->getId() : null)[$column];

        return $schema
            ->columns(1)
            ->components([
                Section::make('مشخصات')
                    ->columns(2)
                    ->schema([
                        TextInput::make(Page::COLUMN_TITLE)
                            ->label('عنوان')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get(Page::COLUMN_SLUG))) {
                                    $set(Page::COLUMN_SLUG, PersianSlug::make((string) $state));
                                }
                            }),
                        TextInput::make(Page::COLUMN_SLUG)
                            ->label('آدرس صفحه')
                            ->prefix('/pages/')
                            ->helperText('حروف کوچک انگلیسی، فارسی یا عدد، جدا با «-». با تغییر آدرس، بنرها خودکار به آدرس جدید می‌روند.')
                            ->required()
                            ->maxLength(120)
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->dehydrateStateUsing(fn (?string $state): string => mb_strtolower(trim((string) $state)))
                            ->rules(fn (?Model $record): array => $rules(Page::COLUMN_SLUG, $record))
                            ->validationMessages(['regex' => 'آدرس فقط حروف، عدد و «-» دارد (مثلاً shipping).', 'unique' => 'این آدرس برای صفحه دیگری است.']),
                        Toggle::make(Page::COLUMN_IS_ACTIVE)
                            ->label('منتشر شود')
                            ->helperText('صفحه خاموش برای مشتری‌ها پیدا نمی‌شود و بنرهای آن نمایش داده نمی‌شوند.')
                            ->default(false),
                        Select::make(Page::COLUMN_TYPE)
                            ->label('نوع صفحه')
                            ->options(PageType::options())
                            ->default(PageType::Page->value)
                            ->selectablePlaceholder(false)
                            ->helperText('مقاله‌ها در «مجلهٔ سلامت» (/mag) فهرست می‌شوند و تاریخ، بازبین، صفحه مرتبط و محصولات دارند.')
                            ->live(),
                    ]),
                Section::make('راهنما')
                    ->description('فقط برای مقاله‌ها. همه اختیاری است.')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => self::isArticle($get))
                    ->schema([
                        DateTimePicker::make(Page::COLUMN_PUBLISHED_AT)
                            ->label('تاریخ انتشار')
                            ->jalali() // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                            ->helperText('خالی بماند تا با اولین انتشار، همان لحظه ثبت شود.'),
                        TextInput::make(Page::COLUMN_REVIEWER)
                            ->label('بازبین')
                            ->maxLength(120)
                            ->placeholder('دکتر …، داروساز')
                            ->helperText('در صفحه: «بازبینی‌شده توسط …». برای راهنماهای سلامت پر شود.'),
                        TextInput::make(Page::COLUMN_READING_MINUTES)
                            ->label('زمان مطالعه')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(Page::MAX_READING_MINUTES)
                            ->suffix('دقیقه')
                            ->placeholder(fn (Get $get): string => 'خودکار: '.PersianDigits::toPersian(ArticleBody::readingMinutes((string) $get(Page::COLUMN_BODY))).' دقیقه')
                            ->helperText('خالی بماند تا از روی متن حساب شود (حدود '.PersianDigits::toPersian(ArticleBody::WORDS_PER_MINUTE).' کلمه در دقیقه).'),
                        Select::make(Page::COLUMN_HUB_TYPE)
                            ->label('نوع صفحه مرتبط')
                            ->options(PageHubType::options())
                            ->placeholder('بدون صفحه مرتبط')
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set(Page::COLUMN_HUB_ID, null)),
                        Select::make(Page::COLUMN_HUB_ID)
                            ->label('صفحه مرتبط (هاب)')
                            ->options(fn (Get $get): array => ($hubType = self::hubType($get)) === null ? [] : app(AdminOptions::class)->names($hubType->value))
                            ->searchable()
                            ->required(fn (Get $get): bool => self::hubType($get) !== null)
                            ->visible(fn (Get $get): bool => self::hubType($get) !== null)
                            ->helperText('راهنما در پایان متن به این صفحه پیوند می‌دهد و آن صفحه در «مجلهٔ سلامت» به این مقاله.'),
                        Select::make('products')
                            ->label('محصولات راهنما')
                            ->multiple()
                            ->searchable()
                            ->maxItems(Page::MAX_PRODUCTS)
                            ->getSearchResultsUsing(fn (string $search): array => app(CatalogLinks::class)->search('product', trim($search)))
                            ->getOptionLabelsUsing(fn (array $values): array => collect($values)
                                ->mapWithKeys(fn (int|string $id): array => [(int) $id => app(CatalogLinks::class)->label('product', (int) $id) ?? 'حذف‌شده'])
                                ->all())
                            ->helperText('تا '.PersianDigits::toPersian(Page::MAX_PRODUCTS).' محصول، به همین ترتیب. فقط محصولات قابل فروش نمایش داده می‌شوند. زیر متن می‌آیند، یا هر جا متن '.Page::PRODUCTS_PLACEHOLDER.' دارد.')
                            ->columnSpanFull(),
                    ]),
                Section::make('متن صفحه')
                    ->schema([
                        RichEditor::make(Page::COLUMN_BODY)
                            ->hiddenLabel()
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['alignStart', 'alignCenter', 'alignEnd'],
                                ['blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                                ['table', 'attachFiles'],
                                ['undo', 'redo'],
                            ])
                            ->fileAttachmentsDisk(PageContent::disk())
                            ->fileAttachmentsDirectory(Page::ATTACHMENTS_DIRECTORY)
                            ->fileAttachmentsVisibility(PageContent::visibility())
                            ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->fileAttachmentsMaxSize(2048)
                            ->extraInputAttributes(['style' => 'min-height: 24rem']),
                    ]),
                Section::make('سئو')
                    ->description('خالی بماند تا عنوان صفحه استفاده شود.')
                    ->collapsed()
                    ->columns(1)
                    ->schema([
                        TextInput::make(Page::COLUMN_SEO_TITLE)->label('عنوان در گوگل')->maxLength(120),
                        Textarea::make(Page::COLUMN_SEO_DESCRIPTION)->label('توضیح در گوگل')->rows(2)->maxLength(300),
                    ]),
            ]);
    }

    private static function isArticle(Get $get): bool
    {
        $type = $get(Page::COLUMN_TYPE);

        return ($type instanceof PageType ? $type : PageType::tryFrom((string) $type)) === PageType::Article;
    }

    private static function hubType(Get $get): ?PageHubType
    {
        $type = $get(Page::COLUMN_HUB_TYPE);

        return $type instanceof PageHubType ? $type : PageHubType::tryFrom((string) $type);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IdColumn::make(searchable: true),
                TextColumn::make(Page::COLUMN_TITLE)->label('عنوان')->searchable()->sortable(),
                TextColumn::make(Page::COLUMN_TYPE)
                    ->label('نوع')
                    ->badge()
                    ->formatStateUsing(fn (PageType $state): string => $state->label()),
                TextColumn::make(Page::COLUMN_SLUG)
                    ->label('آدرس')
                    ->formatStateUsing(fn (string $state): string => '/pages/'.$state)
                    ->url(fn (Page $record): ?string => $record->isActive() && ! $record->trashed() ? $record->url() : null, shouldOpenInNewTab: true)
                    ->extraAttributes(['dir' => 'ltr'])
                    ->copyable()
                    ->copyableState(fn (Page $record): string => $record->url())
                    ->searchable(),
                IconColumn::make(Page::COLUMN_IS_ACTIVE)->label('منتشرشده')->boolean(),
                TextColumn::make(Page::COLUMN_UPDATED_AT)
                    ->label('آخرین ویرایش')
                    ->jalaliDateTime() // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make(Page::COLUMN_TYPE)->label('نوع')->options(PageType::options())->default(PageType::Article->value),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()])
            ->defaultSort(Page::COLUMN_TITLE);
    }

    /**
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
