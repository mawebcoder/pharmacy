<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\BannerData;
use App\Modules\Content\Exceptions\BannerChangeRefused;
use App\Modules\Content\Models\Banner;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Media\Rules\ImageMatchesPreset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * A banner the agent designed (skill hutana-banners, owner, 2026-12-22): saved switched off with its three artworks,
 * through the admin's own SaveBanner and AttachImage, so an admin reviews it in «بنرها», places it and switches it on.
 * All three images are checked against their presets before anything is saved.
 */
final readonly class CreateInactiveBanner
{
    public function __construct(
        private SaveBanner $saveBanner,
        private AttachImage $attachImage,
    ) {}

    /**
     * @param  array<string, UploadedFile>  $images  keyed by Banner::IMAGE_DESKTOP, IMAGE_TABLET and IMAGE_MOBILE
     *
     * @throws BannerChangeRefused
     * @throws ValidationException
     */
    #[\NoDiscard]
    public function __invoke(BannerData $data, array $images, string $altFa): Banner
    {
        $presets = (new Banner)->imagePresets();

        if (array_diff_key($presets, $images) !== []) {
            throw BannerChangeRefused::imagesMissing();
        }

        Validator::make($images, array_map(fn (string $preset): array => ['required', ImageMatchesPreset::for($preset)], $presets))->validate();

        $inactive = new BannerData($data->title, $data->linkType, $data->linkId, $data->externalUrl, false, $data->startsAt, $data->endsAt);

        return DB::transaction(function () use ($inactive, $images, $presets, $altFa): Banner {
            $banner = ($this->saveBanner)($inactive);

            foreach (array_keys($presets) as $collection) {
                $attached = ($this->attachImage)($banner, $collection, $images[$collection], $altFa);
                unset($attached);
            }

            return $banner;
        });
    }
}
