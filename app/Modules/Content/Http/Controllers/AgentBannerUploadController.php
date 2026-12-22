<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Content\Actions\CreateInactiveBanner;
use App\Modules\Content\Data\BannerData;
use App\Modules\Content\Exceptions\BannerChangeRefused;
use App\Modules\Content\Filament\Resources\Banners\BannerResource;
use App\Modules\Content\Models\Banner;
use App\Modules\Content\Support\AgentBannerUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * POST /agent/banners/upload: the three artworks of a banner the agent designed, sent to the signed one-time link of
 * content_create_banner (skill hutana-banners, owner, 2026-12-22). The banner is created switched off; the answer is its
 * id and its page in «بنرها». The signature (route middleware «signed») protects the title, link and schedule.
 */
final class AgentBannerUploadController
{
    public function __invoke(Request $request, CreateInactiveBanner $createBanner): JsonResponse
    {
        $nonce = (string) $request->query(AgentBannerUpload::PARAM_NONCE, '');

        if ($nonce === '' || ! AgentBannerUpload::claim($nonce)) {
            return response()->json(['code' => 'link_used', 'message' => 'This upload link was already used. Ask content_create_banner for a new one.'], 409);
        }

        $images = [];

        foreach (array_keys((new Banner)->imagePresets()) as $collection) {
            $file = $request->file($collection);

            if ($file instanceof UploadedFile) {
                $images[$collection] = $file;
            }
        }

        try {
            $banner = $createBanner(
                BannerData::fromArray($request->query()),
                $images,
                (string) $request->query(AgentBannerUpload::PARAM_ALT, ''),
            );
        } catch (BannerChangeRefused $refused) {
            AgentBannerUpload::release($nonce);

            return response()->json(['code' => 'banner_refused', 'message' => $refused->getMessage()], 422);
        } catch (ValidationException $invalid) {
            AgentBannerUpload::release($nonce);

            return response()->json(['code' => 'image_invalid', 'message' => $invalid->getMessage(), 'errors' => $invalid->errors()], 422);
        }

        return response()->json([
            'banner_id' => $banner->getId(),
            'title' => $banner->getTitle(),
            'is_active' => false,
            'admin_url' => BannerResource::getUrl('edit', ['record' => $banner], panel: 'admin'),
        ], 201);
    }
}
