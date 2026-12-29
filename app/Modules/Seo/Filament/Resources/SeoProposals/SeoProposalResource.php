<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\SeoProposals;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplySeoProposal;
use App\Modules\Seo\Actions\RejectSeoProposal;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\SeoProposals\Pages\ManageSeoProposals;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * «پیشنهادهای سئو» (hutana-seo-mcp): SEO titles and meta descriptions proposed by the SEO MCP agent. Nothing reaches
 * the site until an admin with Approve:SeoProposal approves a row (ApplySeoProposal); health content needs a
 * reviewer note. Rows cannot be edited: reject with the reason and the agent proposes again.
 */
final class SeoProposalResource extends Resource
{
    protected static ?string $model = SeoProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?string $navigationParentItem = AdminNavigation::SYSTEM_SEO;

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'پیشنهاد سئو';

    protected static ?string $pluralModelLabel = 'پیشنهادهای سئو';

    private const int MAX_BULK = 20;

    public static function getNavigationBadge(): ?string
    {
        $pending = SeoProposal::query()->where(SeoProposal::COLUMN_STATUS, SeoProposalStatus::Pending)->count();

        return $pending === 0 ? null : PersianDigits::toPersian($pending);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(SeoProposal::COLUMN_ID, 'desc')
            ->description('پیشنهادهای عامل سئو. تا تأیید نشوند چیزی در سایت تغییر نمی‌کند. پیشنهادهای مکمل، دارو و تجهیزات پزشکی («سلامت») با یادداشت داروساز تأیید می‌شوند.')
            ->columns([
                IdColumn::make(),
                TextColumn::make(SeoProposal::COLUMN_ENTITY_TYPE)->label('نوع')->badge()->formatStateUsing(fn (SeoEntityType $state): string => $state->label()),
                TextColumn::make(SeoProposal::COLUMN_URL)->label('صفحه')->url(fn (SeoProposal $record): string => $record->getUrl(), shouldOpenInNewTab: true)->formatStateUsing(fn (string $state): string => rawurldecode((string) parse_url($state, PHP_URL_PATH)))->wrap()->extraAttributes(['dir' => 'ltr']),
                TextColumn::make(SeoProposal::COLUMN_FIELD)->label('فیلد')->formatStateUsing(fn (string $state): string => match ($state) {
                    'seo_title' => 'عنوان صفحه',
                    'seo_description' => 'توضیحات متا',
                    'short_description' => 'توضیح کوتاه',
                    'description' => 'توضیحات',
                    'body' => 'متن صفحه',
                    'image_alt' => 'متن جایگزین تصویر',
                    'name_fa' => 'نام',
                    'name_en' => 'نام انگلیسی',
                    'slug' => 'نامک (آدرس)',
                    'title' => 'نام صفحه',
                    default => $state,
                }),
                TextColumn::make(SeoProposal::COLUMN_BEFORE)->label('مقدار فعلی')->formatStateUsing(fn (string $state): string => self::plain($state))->wrap()->placeholder('— خالی —')->description(fn (SeoProposal $record): string => self::length($record->getBefore())),
                TextColumn::make(SeoProposal::COLUMN_AFTER)->label('پیشنهاد')->formatStateUsing(fn (string $state): string => self::plain($state))->wrap()->placeholder('— پاک‌کردن —')->description(fn (SeoProposal $record): string => self::length($record->getAfter())),
                TextColumn::make(SeoProposal::COLUMN_RATIONALE)->label('دلیل')->wrap()->limit(160)->toggleable(),
                TextColumn::make(SeoProposal::COLUMN_FLAGS)->label('بازبینی')->badge()->color('warning')->formatStateUsing(fn (string $state): string => match ($state) {
                    SeoProposal::FLAG_YMYL_REVIEW => 'سلامت',
                    SeoProposal::FLAG_CLAIM_WORD => 'واژهٔ ادعای سلامت',
                    default => $state,
                }),
                TextColumn::make(SeoProposal::COLUMN_STATUS)->label('وضعیت')->badge()->formatStateUsing(fn (SeoProposalStatus $state): string => $state->label())
                    ->color(fn (SeoProposalStatus $state): string => match ($state) {
                        SeoProposalStatus::Pending => 'warning',
                        SeoProposalStatus::Applied => 'success',
                        SeoProposalStatus::Rejected => 'danger',
                        SeoProposalStatus::Stale => 'gray',
                    }),
                TextColumn::make(SeoProposal::COLUMN_REVIEW_NOTE)->label('یادداشت بازبین')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(SeoProposal::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime()->toggleable(), // @phpstan-ignore method.notFound (macro)
            ])
            ->filters([
                SelectFilter::make(SeoProposal::COLUMN_STATUS)->label('وضعیت')->options(SeoProposalStatus::options())->default(SeoProposalStatus::Pending->value),
                SelectFilter::make(SeoProposal::COLUMN_ENTITY_TYPE)->label('نوع')->options(SeoEntityType::options()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('تأیید و انتشار')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (SeoProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->modalDescription(fn (SeoProposal $record): string => 'این مقدار همین حالا روی سایت می‌نشیند: «'.($record->getAfter() ?? '— خالی —').'»')
                    ->schema(fn (SeoProposal $record): array => [
                        Textarea::make('note')
                            ->label($record->needsYmylReview() ? 'یادداشت داروساز (لازم)' : 'یادداشت (اختیاری)')
                            ->required($record->needsYmylReview())
                            ->maxLength(1000)
                            ->rows(3),
                    ])
                    ->action(fn (SeoProposal $record, array $data) => self::approve(collect([$record]), $data['note'] ?? null)),
                Action::make('reject')
                    ->label('رد')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (SeoProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد (به عامل سئو نشان داده می‌شود)')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (SeoProposal $record, array $data) => self::reject(collect([$record]), $data['note'])),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')
                    ->label('تأیید انتخاب‌شده‌ها')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (): bool => self::mayApprove())
                    ->schema([Textarea::make('note')->label('یادداشت (برای پیشنهادهای سلامت لازم است)')->maxLength(1000)->rows(3)])
                    ->action(fn (Collection $records, array $data) => self::approve($records, $data['note'] ?? null))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('rejectSelected')
                    ->label('رد انتخاب‌شده‌ها')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (): bool => self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (Collection $records, array $data) => self::reject($records, $data['note']))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSeoProposals::route('/')];
    }

    /**
     * Each row is applied on its own, so one stale or refused row does not block the others.
     *
     * @param  Collection<int, SeoProposal>  $records
     */
    private static function approve(Collection $records, ?string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $counts = ['applied' => 0, 'stale' => 0, 'refused' => []];

        foreach ($records as $proposal) {
            try {
                $status = app(ApplySeoProposal::class)($proposal, self::admin(), $note);
                $status === SeoProposalStatus::Applied ? $counts['applied']++ : $counts['stale']++;
            } catch (SeoProposalRefused $refused) {
                $counts['refused'][] = '#'.PersianDigits::toPersian($proposal->getId()).': '.$refused->getMessage();
            }
        }

        $notes = [
            ...($counts['stale'] > 0 ? ['پیشنهاد کهنه یعنی مقدار فعلی پس از پیشنهاد عوض شده بود؛ چیزی تغییر نکرد.'] : []),
            ...$counts['refused'],
        ];

        Notification::make()
            ->title('منتشر شد: '.PersianDigits::toPersian($counts['applied']).' — کهنه: '.PersianDigits::toPersian($counts['stale']).' — نپذیرفته: '.PersianDigits::toPersian(count($counts['refused'])))
            ->body($notes === [] ? null : implode("\n", $notes))
            ->status($counts['refused'] === [] ? 'success' : 'warning')
            ->send();
    }

    /**
     * @param  Collection<int, SeoProposal>  $records
     */
    private static function reject(Collection $records, string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $rejected = 0;

        foreach ($records as $proposal) {
            try {
                app(RejectSeoProposal::class)($proposal, self::admin(), $note);
                $rejected++;
            } catch (SeoProposalRefused) {
                // Already reviewed: left as it is.
            }
        }

        Notification::make()->title('رد شد: '.PersianDigits::toPersian($rejected))->success()->send();
    }

    /**
     * @param  Collection<int, SeoProposal>  $records
     */
    private static function tooMany(Collection $records): bool
    {
        if ($records->count() <= self::MAX_BULK) {
            return false;
        }

        Notification::make()->title('حداکثر '.PersianDigits::toPersian(self::MAX_BULK).' پیشنهاد را با هم انتخاب کنید.')->danger()->send();

        return true;
    }

    private static function mayApprove(): bool
    {
        return auth('admin')->user()?->can('Approve:SeoProposal') ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }

    private static function length(?string $value): string
    {
        return PersianDigits::toPersian(mb_strlen(self::plain($value))).' نویسه';
    }

    /**
     * Rich text (descriptions, page bodies) as plain text, shortened, for the list; links show their target.
     */
    private static function plain(?string $value): string
    {
        $value = (string) preg_replace('#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', '$2 [$1]', (string) $value);

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 600);
    }
}
