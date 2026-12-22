<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use App\Modules\Content\Data\BannerData;
use App\Modules\Content\Models\Banner;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The one-time upload link of an agent banner (skill hutana-banners, owner, 2026-12-22). The banner's title, link
 * target and schedule travel in the signed URL, so nobody can change them, and a random nonce makes the link work for
 * one successful upload only. Nothing is stored until the images arrive (AgentBannerUploadController).
 */
final class AgentBannerUpload
{
    public const int MINUTES_VALID = 30;

    public const string ROUTE = 'banners.agent-upload';

    public const string PARAM_NONCE = 'nonce';

    public const string PARAM_ALT = 'alt';

    /**
     * @return array{upload_url: string, expires_at: string}
     */
    public static function link(BannerData $data, string $altFa): array
    {
        $expiresAt = now()->addMinutes(self::MINUTES_VALID);

        $url = URL::temporarySignedRoute(self::ROUTE, $expiresAt, array_filter([
            Banner::COLUMN_TITLE => $data->title,
            Banner::COLUMN_LINK_TYPE => $data->linkType->value,
            Banner::COLUMN_LINK_ID => $data->linkId,
            Banner::COLUMN_EXTERNAL_URL => $data->externalUrl,
            Banner::COLUMN_STARTS_AT => $data->startsAt?->toIso8601String(),
            Banner::COLUMN_ENDS_AT => $data->endsAt?->toIso8601String(),
            self::PARAM_ALT => $altFa,
            self::PARAM_NONCE => Str::random(40),
        ], fn (mixed $value): bool => $value !== null && $value !== ''));

        return ['upload_url' => $url, 'expires_at' => $expiresAt->toIso8601String()];
    }

    /**
     * Claims the link's nonce; false when it was already used. Released again when the upload fails, so the agent can
     * fix the images and send them again before the link expires.
     */
    public static function claim(string $nonce): bool
    {
        return Cache::add(self::nonceKey($nonce), true, Carbon::now()->addMinutes(self::MINUTES_VALID + 5));
    }

    public static function release(string $nonce): void
    {
        Cache::forget(self::nonceKey($nonce));
    }

    private static function nonceKey(string $nonce): string
    {
        return 'agent-banner-upload:'.$nonce;
    }
}
