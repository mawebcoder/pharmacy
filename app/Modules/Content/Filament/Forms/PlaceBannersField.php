<?php

declare(strict_types=1);

namespace App\Modules\Content\Filament\Forms;

use App\Modules\Catalog\Support\AdminOptionLabel;
use App\Modules\Content\Enums\BannerPlace;
use App\Modules\Content\Models\Banner;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;

/**
 * The banners of one place, in order (drag to reorder, at most 6), picked from the library with their mobile artwork
 * as a round preview. Used in home slider widgets. Each item holds one banner_id; toState() and ids() convert from and to
 * the list of banner ids. Not a simple repeater: Filament wraps a simple repeater's items again each time the form is
 * filled, and the edit modal fills it twice, so the picker showed «[object Object]» and saving placed banner #1.
 */
final class PlaceBannersField
{
    private const string BANNER_ID = 'banner_id';

    public static function make(string $name = 'banner_ids'): Repeater
    {
        return Repeater::make($name)
            ->label('بنرها (به ترتیب نمایش)')
            ->schema([
                Select::make(self::BANNER_ID)
                    ->hiddenLabel()
                    ->allowHtml()
                    ->searchable()
                    ->required()
                    ->options(fn (): array => self::options())
                    ->getSearchResultsUsing(fn (string $search): array => self::options($search)),
            ])
            ->reorderable()
            ->maxItems(BannerPlace::MAX_BANNERS)
            ->defaultItems(0)
            ->addActionLabel('افزودن بنر')
            ->helperText('حداکثر ۶ بنر؛ با بیش از یکی، اسلایدر نمایش داده می‌شود. بنرهای غیرفعال یا خارج از زمان‌بندی نمایش داده نمی‌شوند.');
    }

    /**
     * The repeater's items for a list of banner ids, in order.
     *
     * @param  list<int>  $bannerIds
     * @return list<array{banner_id: int}>
     */
    public static function toState(array $bannerIds): array
    {
        return array_map(fn (int $bannerId): array => [self::BANNER_ID => $bannerId], $bannerIds);
    }

    /**
     * The banner ids picked in the repeater, in order, skipping empty rows.
     *
     * @param  array<array-key, mixed>  $state
     * @return list<int>
     */
    public static function ids(array $state): array
    {
        $ids = [];

        foreach ($state as $item) {
            $bannerId = is_array($item) ? ($item[self::BANNER_ID] ?? null) : $item;

            if (filled($bannerId)) {
                $ids[] = (int) $bannerId;
            }
        }

        return $ids;
    }

    /**
     * @return array<int, string>
     */
    private static function options(string $search = ''): array
    {
        $options = [];
        $banners = Banner::query()
            ->with('media')
            ->when($search !== '', fn ($query) => $query->where(Banner::COLUMN_TITLE, 'like', '%'.trim($search).'%'))
            ->latest()
            ->limit(50)
            ->get();

        foreach ($banners as $banner) {
            $options[$banner->getId()] = AdminOptionLabel::html($banner->getMobileImage(), 480, $banner->getTitle(), $banner->isActive() ? null : 'غیرفعال');
        }

        return $options;
    }
}
