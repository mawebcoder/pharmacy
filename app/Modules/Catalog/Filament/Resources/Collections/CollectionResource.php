<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\Collections;

use App\Modules\Catalog\Actions\DeleteCollection;
use App\Modules\Catalog\Actions\SaveCollection;
use App\Modules\Catalog\Data\CollectionData;
use App\Modules\Catalog\Enums\CollectionKind;
use App\Modules\Catalog\Exceptions\CollectionChangeRefused;
use App\Modules\Catalog\Filament\Resources\Collections\Pages\CreateCollection;
use App\Modules\Catalog\Filament\Resources\Collections\Pages\EditCollection;
use App\Modules\Catalog\Filament\Resources\Collections\Pages\ListCollections;
use App\Modules\Catalog\Filament\Resources\Collections\RelationManagers\CollectionProductsRelationManager;
use App\Modules\Catalog\Http\Requests\StoreCollectionRequest;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Content\Models\HomeWidget;
use App\Modules\Content\Queries\HomeWidgetItems;
use App\Modules\Media\Filament\Forms\ImageUpload;
use App\Modules\Media\Filament\Tables\ImageThumbnail;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * Collections (roadmap S14): hand-picked product lists in the admin's order, with an optional small icon and a
 * schedule. «محصولات محبوب» is the system collection shown in the empty search box.
 */
final class CollectionResource extends Resource
{
    protected static ?string $model = ProductCollection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'کاتالوگ';

    protected static ?string $navigationParentItem = AdminNavigation::CATALOG_MERCHANDISING;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'کالکشن';

    protected static ?string $pluralModelLabel = 'کالکشن‌ها';

    protected static ?string $recordTitleAttribute = ProductCollection::COLUMN_NAME_FA;

    /**
     * The «صفحه اصلی» column text of a collection whose rail the home page shows.
     */
    private const string SHOWN_ON_HOME_PAGE = 'نمایش داده می‌شود';

    public static function form(Schema $schema): Schema
    {
        $rules = fn (?ProductCollection $record, string $field, ?CollectionKind $kind = null): array => StoreCollectionRequest::baseRules($record?->getId(), $kind)[$field];

        return $schema
            ->columns(1)
            ->components([
                Section::make('مشخصات')
                    ->columns(2)
                    ->schema([
                        TextInput::make(ProductCollection::COLUMN_NAME_FA)
                            ->label('نام فارسی')
                            ->required()
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_NAME_FA)),
                        TextInput::make(ProductCollection::COLUMN_NAME_EN)
                            ->label('نام انگلیسی')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_NAME_EN)),
                        TextInput::make(ProductCollection::COLUMN_SLUG)
                            ->label('نامک (آدرس)')
                            ->prefix('/collections/')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->disabled(fn (?ProductCollection $record): bool => $record?->isSystem() ?? false)
                            ->rules(fn (?ProductCollection $record, Get $get): array => $rules($record, ProductCollection::COLUMN_SLUG, self::kind($get)))
                            ->helperText(fn (?ProductCollection $record): string => match (true) {
                                $record?->isSystem() ?? false => 'نامک کالکشن سیستمی ثابت است.',
                                $record instanceof ProductCollection => 'تغییر نامک، پیوندهای قبلی این کالکشن را از کار می‌اندازد.',
                                default => 'خالی بگذارید تا از نام انگلیسی (یا فارسی) ساخته شود. کالکشن موقت با promo- شروع می‌شود و دائمی و فصلی سال ندارند.',
                            }),
                        TextInput::make(ProductCollection::COLUMN_SORT)
                            ->label('ترتیب در فهرست کالکشن‌ها')
                            ->numeric()
                            ->default(0)
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_SORT)),
                        Textarea::make(ProductCollection::COLUMN_DESCRIPTION)
                            ->label('توضیح کوتاه')
                            ->rows(2)
                            ->columnSpanFull()
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_DESCRIPTION)),
                    ]),
                Section::make('نمایش')
                    ->columns(3)
                    ->schema([
                        Toggle::make(ProductCollection::COLUMN_IS_ACTIVE)
                            ->label('فعال')
                            ->default(true)
                            ->inline(false),
                        DateTimePicker::make(ProductCollection::COLUMN_STARTS_AT)
                            ->label('شروع نمایش')
                            ->helperText('خالی یعنی از همین حالا.'),
                        DateTimePicker::make(ProductCollection::COLUMN_ENDS_AT)
                            ->label('پایان نمایش')
                            ->helperText('خالی یعنی بدون پایان.')
                            ->visible(fn (Get $get): bool => self::kind($get) !== CollectionKind::Evergreen)
                            ->rules(fn (?ProductCollection $record, Get $get): array => $rules($record, ProductCollection::COLUMN_ENDS_AT, self::kind($get))),
                    ]),
                Section::make('نوع کالکشن و ایندکس گوگل')
                    ->description('نوع کالکشن تعیین می‌کند گوگل آن را ایندکس کند یا نه و بیرون از بازهٔ نمایش چه اتفاقی بیفتد.')
                    ->columns(3)
                    ->schema([
                        Select::make(ProductCollection::COLUMN_KIND)
                            ->label('نوع')
                            ->options(CollectionKind::options())
                            ->default(CollectionKind::Evergreen->value)
                            ->required()
                            ->live()
                            ->helperText(fn (Get $get): string => match (self::kind($get)) {
                                CollectionKind::Seasonal => 'آدرس ثابت و بدون سال. بیرون از فصل صفحه با پیام «خارج از فصل» باز می‌ماند تا رتبهٔ گوگل حفظ شود.',
                                CollectionKind::Temporary => 'کمپین یا انتخاب موقت: هرگز ایندکس نمی‌شود و پس از پایان با ریدایرکت ۳۰۱ به مقصد زیر می‌رود.',
                                default => 'کالکشن همیشگی (نیاز، روتین، ترکیب یا برند): ایندکس می‌شود و تاریخ پایان ندارد.',
                            }),
                        Toggle::make(ProductCollection::COLUMN_NOINDEX)
                            ->label('ایندکس نشود')
                            ->helperText('برای کالکشن کم‌محتوا یا هم‌موضوع با یک دسته‌بندی. کالکشن موقت همیشه ایندکس نمی‌شود.')
                            ->inline(false)
                            ->visible(fn (Get $get): bool => self::kind($get) !== CollectionKind::Temporary),
                        TextInput::make(ProductCollection::COLUMN_REDIRECT_TO)
                            ->label('مقصد پس از پایان')
                            ->placeholder('/categories/skin-care')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->helperText('یک آدرس داخل سایت که با / شروع شود. خالی یعنی فهرست کالکشن‌ها.')
                            ->visible(fn (Get $get): bool => self::kind($get) === CollectionKind::Temporary)
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_REDIRECT_TO)),
                    ]),
                Section::make('آیکن')
                    ->description('آیکن کوچکی که کنار نام کالکشن نمایش داده می‌شود (اختیاری).')
                    ->schema([
                        ImageUpload::make(ProductCollection::IMAGE_ICON, 'category_icon')->label('آیکن'),
                    ]),
                Section::make('سئو')
                    ->description('خالی بگذارید تا از نام و توضیح کوتاه کالکشن استفاده شود.')
                    ->collapsible()
                    ->schema([
                        TextInput::make(ProductCollection::COLUMN_SEO_TITLE)
                            ->label('عنوان صفحه')
                            ->maxLength(255)
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_SEO_TITLE)),
                        Textarea::make(ProductCollection::COLUMN_SEO_DESCRIPTION)
                            ->label('توضیحات متا')
                            ->rows(3)
                            ->maxLength(500)
                            ->rules(fn (?ProductCollection $record): array => $rules($record, ProductCollection::COLUMN_SEO_DESCRIPTION)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('products'))
            ->columns([
                IdColumn::make(searchable: true),
                ImageThumbnail::make(ProductCollection::IMAGE_ICON, 'category_icon'),
                TextColumn::make(ProductCollection::COLUMN_NAME_FA)
                    ->label('نام')
                    ->description(fn (ProductCollection $record): ?string => $record->isSystem() ? 'سیستمی: جعبه جستجوی خالی' : $record->getNameEn())
                    ->searchable([ProductCollection::COLUMN_NAME_FA, ProductCollection::COLUMN_NAME_EN])
                    ->sortable(),
                TextColumn::make('products_count')->label('محصولات')->numeric(),
                TextColumn::make(ProductCollection::COLUMN_KIND)
                    ->label('نوع')
                    ->badge()
                    ->formatStateUsing(fn (CollectionKind $state): string => $state->label())
                    ->color(fn (CollectionKind $state): string => $state->color())
                    ->description(fn (ProductCollection $record): ?string => $record->isNoindex() ? 'ایندکس نمی‌شود' : null),
                ToggleColumn::make(ProductCollection::COLUMN_IS_ACTIVE)
                    ->label('فعال')
                    ->disabled(fn (ProductCollection $record): bool => $record->trashed() || ! (auth('admin')->user()?->can('update', $record) ?? false))
                    ->updateStateUsing(fn (ProductCollection $record, bool $state, SaveCollection $saveCollection): bool => $saveCollection(
                        CollectionData::fromArray([...$record->attributesToArray(), ProductCollection::COLUMN_IS_ACTIVE => $state]),
                        $record,
                    )->isActive()),
                TextColumn::make('home_page')
                    ->label('صفحه اصلی')
                    ->badge()
                    ->placeholder('—')
                    ->state(function (ProductCollection $record): ?string {
                        $rail = self::homeRails()[$record->getId()] ?? null;

                        return $rail === null ? null : ($rail['hidden_reason'] ?? self::SHOWN_ON_HOME_PAGE);
                    })
                    ->color(fn (string $state, ProductCollection $record): string => match (true) {
                        $state === self::SHOWN_ON_HOME_PAGE => 'success',
                        self::homeRails()[$record->getId()]['widget']->isLive() => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn (ProductCollection $record): string => isset(self::homeRails()[$record->getId()])
                        ? 'ردیف محصولات این کالکشن در «چیدمان صفحه اصلی»'
                        : 'در «چیدمان صفحه اصلی» ردیفی برای این کالکشن نیست.'),
                IconColumn::make('scheduled')
                    ->label('زمان‌بندی')
                    // A clock when a schedule is set; nothing otherwise (a false state would show a red cross).
                    ->state(fn (ProductCollection $record): ?bool => $record->getStartsAt() instanceof Carbon || $record->getEndsAt() instanceof Carbon ? true : null)
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedClock)
                    ->trueColor('gray'),
                TextColumn::make(ProductCollection::COLUMN_SORT)->label('ترتیب')->sortable(),
            ])
            ->filters([SelectFilter::make(ProductCollection::COLUMN_KIND)->label('نوع')->options(CollectionKind::options()), TrashedFilter::make()])
            ->recordActions([EditAction::make(), self::deleteAction(), RestoreAction::make()])
            ->defaultSort(ProductCollection::COLUMN_SORT);
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (ProductCollection $record): bool => ! $record->isSystem() && ! $record->trashed())
            ->modalDescription(fn (ProductCollection $record): string => 'این کالکشن با '.PersianDigits::toPersian($record->products()->count()).' محصول به سطل زباله می‌رود؛ خود محصولات حذف نمی‌شوند.')
            ->using(function (ProductCollection $record, DeleteCollection $deleteCollection, Action $action): bool {
                try {
                    $deleteCollection($record);
                } catch (CollectionChangeRefused $refused) {
                    $action->failureNotificationTitle($refused->getMessage());

                    return false;
                }

                return true;
            });
    }

    /**
     * The home page's collection rails by collection id, read once per request.
     *
     * @return array<int, array{widget: HomeWidget, hidden_reason: ?string}>
     */
    private static function homeRails(): array
    {
        return once(fn (): array => app(HomeWidgetItems::class)->collectionRails());
    }

    private static function kind(Get $get): ?CollectionKind
    {
        $value = $get(ProductCollection::COLUMN_KIND);

        return $value instanceof CollectionKind ? $value : CollectionKind::tryFrom((string) $value);
    }

    public static function getRelations(): array
    {
        return [CollectionProductsRelationManager::class];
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
            'index' => ListCollections::route('/'),
            'create' => CreateCollection::route('/create'),
            'edit' => EditCollection::route('/{record}/edit'),
        ];
    }
}
