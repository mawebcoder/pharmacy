<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\ProductReviews;

use App\Modules\Catalog\Actions\ChangeProductReviewStatus;
use App\Modules\Catalog\Actions\MarkProductReviewViewed;
use App\Modules\Catalog\Actions\ReplyToProductReview;
use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Modules\Catalog\Filament\Resources\ProductReviews\Pages\ViewProductReview;
use App\Modules\Catalog\Http\Requests\StoreProductReviewRequest;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Identity\Queries\CustomerLabels;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * «نظرات» (owner, 2026-12-24): customers' comments on products, newest first. Staff press «دیده شد» once they have
 * seen a comment; the comments nobody has marked seen are counted on the menu. A comment shows on the product page only
 * once approved, and only staff answer it («پاسخ هوتانا» under the comment).
 */
final class ProductReviewResource extends Resource
{
    protected static ?string $model = ProductReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'کاتالوگ';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'نظر';

    protected static ?string $pluralModelLabel = 'نظرات';

    public static function getNavigationBadge(): ?string
    {
        $unviewed = ProductReview::query()->unviewed()->count();

        return $unviewed > 0 ? PersianDigits::toPersian($unviewed) : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'نظرهای دیده‌نشده';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('نظر')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                ->schema([
                    TextEntry::make('product')
                        ->label('محصول')
                        ->state(fn (ProductReview $record): string => (string) $record->getProduct()?->getNameFa())
                        ->url(fn (ProductReview $record): ?string => $record->getProduct() === null ? null : route('products.show', $record->getProduct()->getSlug()))
                        ->openUrlInNewTab(),
                    TextEntry::make(ProductReview::COLUMN_CUSTOMER_ID)
                        ->label('مشتری')
                        ->formatStateUsing(fn (int $state): string => app(CustomerLabels::class)->for([$state])[$state] ?? '—'),
                    TextEntry::make(ProductReview::COLUMN_CREATED_AT)
                        ->label('ارسال')
                        ->jalaliDateTime(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                    TextEntry::make(ProductReview::COLUMN_STATUS)
                        ->label('وضعیت')
                        ->badge()
                        ->formatStateUsing(fn (ProductReviewStatus $state): string => $state->label())
                        ->color(fn (ProductReviewStatus $state): string => $state->color()),
                    TextEntry::make(ProductReview::COLUMN_RATING)
                        ->label('امتیاز')
                        ->placeholder('بدون امتیاز')
                        ->formatStateUsing(fn (int $state): string => self::stars($state)),
                    TextEntry::make(ProductReview::COLUMN_BODY)
                        ->label('متن')
                        ->columnSpanFull()
                        ->extraAttributes(['class' => 'whitespace-pre-line']),
                    TextEntry::make(ProductReview::COLUMN_ADMIN_REPLY)
                        ->label('پاسخ هوتانا')
                        ->placeholder('هنوز پاسخی داده نشده.')
                        ->columnSpanFull()
                        ->extraAttributes(['class' => 'whitespace-pre-line']),
                    TextEntry::make(ProductReview::COLUMN_VIEWED_AT)
                        ->label('دیده شد')
                        ->placeholder('دیده نشده')
                        ->jalaliDateTime(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                    TextEntry::make(ProductReview::COLUMN_HELPFUL_COUNT)
                        ->label('مفید بود')
                        ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state)),
                ]),
        ]);
    }

    /**
     * «★★★★☆ ۴» for a comment's stars (owner, 2026-12-26).
     */
    private static function stars(int $rating): string
    {
        return str_repeat('★', $rating).str_repeat('☆', ProductReview::MAX_RATING - $rating).' '.PersianDigits::toPersian($rating);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('product'))
            ->defaultSort(ProductReview::COLUMN_CREATED_AT, 'desc')
            ->columns([
                IdColumn::make(searchable: true),
                TextColumn::make('product')
                    ->label('محصول')
                    ->state(fn (ProductReview $record): string => (string) $record->getProduct()?->getNameFa())
                    ->description(fn (ProductReview $record): string => app(CustomerLabels::class)->for([$record->getCustomerId()])[$record->getCustomerId()] ?? '')
                    ->wrap(),
                TextColumn::make(ProductReview::COLUMN_RATING)
                    ->label('امتیاز')
                    ->placeholder('—')
                    ->formatStateUsing(fn (int $state): string => self::stars($state))
                    ->sortable(),
                TextColumn::make(ProductReview::COLUMN_BODY)->label('متن')->limit(70)->wrap()->searchable(),
                TextColumn::make(ProductReview::COLUMN_STATUS)
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (ProductReviewStatus $state): string => $state->label())
                    ->color(fn (ProductReviewStatus $state): string => $state->color()),
                TextColumn::make('seen')
                    ->label('دیده شد')
                    ->badge()
                    ->state(fn (ProductReview $record): string => $record->isViewed() ? 'دیده شد' : 'دیده نشده')
                    ->color(fn (ProductReview $record): string => $record->isViewed() ? 'gray' : 'warning'),
                TextColumn::make('replied')
                    ->label('پاسخ')
                    ->state(fn (ProductReview $record): string => $record->getAdminReply() === null ? '—' : 'پاسخ داده شد'),
                TextColumn::make(ProductReview::COLUMN_CREATED_AT)
                    ->label('ارسال')
                    ->jalaliDateTime() // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make(ProductReview::COLUMN_STATUS)->label('وضعیت')->options(ProductReviewStatus::options()),
                TernaryFilter::make(ProductReview::COLUMN_VIEWED_AT)
                    ->label('دیده شد')
                    ->nullable()
                    ->trueLabel('دیده‌شده')
                    ->falseLabel('دیده‌نشده'),
            ])
            ->recordActions([ViewAction::make(), ...self::moderationActions()]);
    }

    /**
     * «دیده شد», «تأیید», «رد» and «پاسخ», for the table rows and the comment's page, each for staff who may update
     * comments.
     *
     * @return list<Action>
     */
    public static function moderationActions(): array
    {
        $canUpdate = fn (ProductReview $record): bool => auth('admin')->user()?->can('update', $record) ?? false;

        return [
            Action::make('markViewed')
                ->label('دیده شد')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->visible(fn (ProductReview $record): bool => ! $record->isViewed() && $canUpdate($record))
                ->action(function (ProductReview $record, MarkProductReviewViewed $markViewed): void {
                    $markViewed($record, (int) auth('admin')->id());
                    Notification::make()->success()->title('نظر دیده‌شده علامت خورد.')->send();
                }),
            Action::make('approve')
                ->label('تأیید')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (ProductReview $record): bool => $record->getStatus() !== ProductReviewStatus::Approved && $canUpdate($record))
                ->action(function (ProductReview $record, ChangeProductReviewStatus $changeStatus): void {
                    $changeStatus($record, ProductReviewStatus::Approved);
                    Notification::make()->success()->title('نظر تأیید شد و در صفحهٔ محصول نمایش داده می‌شود.')->send();
                }),
            Action::make('reject')
                ->label('رد')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('نظر از صفحهٔ محصول برداشته می‌شود و نمایش داده نمی‌شود.')
                ->visible(fn (ProductReview $record): bool => $record->getStatus() !== ProductReviewStatus::Rejected && $canUpdate($record))
                ->action(function (ProductReview $record, ChangeProductReviewStatus $changeStatus): void {
                    $changeStatus($record, ProductReviewStatus::Rejected);
                    Notification::make()->success()->title('نظر رد شد.')->send();
                }),
            Action::make('reply')
                ->label(fn (ProductReview $record): string => $record->getAdminReply() === null ? 'پاسخ' : 'ویرایش پاسخ')
                ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                ->color('primary')
                ->modalHeading('پاسخ هوتانا')
                ->modalDescription(fn (ProductReview $record): string => $record->getBody())
                ->fillForm(fn (ProductReview $record): array => [ProductReview::COLUMN_ADMIN_REPLY => $record->getAdminReply()])
                ->schema([
                    Textarea::make(ProductReview::COLUMN_ADMIN_REPLY)
                        ->label('متن پاسخ')
                        ->rows(5)
                        ->maxLength(StoreProductReviewRequest::MAX_LENGTH)
                        ->helperText('زیر نظر مشتری با عنوان «پاسخ هوتانا» نمایش داده می‌شود. خالی بگذارید تا پاسخ برداشته شود.'),
                ])
                ->visible($canUpdate)
                ->action(function (ProductReview $record, array $data, ReplyToProductReview $reply): void {
                    $reply($record, $data[ProductReview::COLUMN_ADMIN_REPLY] ?? null, (int) auth('admin')->id());
                    Notification::make()->success()->title($record->getAdminReply() === null ? 'پاسخ برداشته شد.' : 'پاسخ ذخیره شد.')->send();
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductReviews::route('/'),
            'view' => ViewProductReview::route('/{record}'),
        ];
    }
}
