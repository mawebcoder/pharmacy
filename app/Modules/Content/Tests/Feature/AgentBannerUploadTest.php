<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Content\Data\BannerData;
use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Models\Banner;
use App\Modules\Content\Support\AgentBannerUpload;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\ContentCreateBanner;
use Illuminate\Http\UploadedFile;

/**
 * @return array{upload_url: string, expires_at: string}
 */
function agentBannerLink(ProductCollection $collection, string $title = 'یلدا با پوست شاداب'): array
{
    return AgentBannerUpload::link(new BannerData($title, LinkType::Collection, $collection->getId(), null, true, null, null), 'انار و کرم‌های آبرسان یلدا');
}

/**
 * @return array<string, UploadedFile>
 */
function bannerArtworks(): array
{
    return [
        Banner::IMAGE_DESKTOP => testImage(1920, 600, 'png', 'desktop'),
        Banner::IMAGE_TABLET => testImage(1536, 768, 'png', 'tablet'),
        Banner::IMAGE_MOBILE => testImage(800, 400, 'png', 'mobile'),
    ];
}

describe('content_create_banner', function (): void {
    it('answers a one-time upload link after the user\'s yes and saves nothing yet', function (): void {
        $collection = ProductCollection::factory()->create();

        HutanaSeoServer::tool(ContentCreateBanner::class, ['title' => 'یلدا با پوست شاداب', 'link_type' => 'collection', 'link_id' => $collection->getId(), 'user_confirmed' => true])
            ->assertOk()
            ->assertSee(['agent/banners/upload', '1920×600']);

        expect(Banner::query()->count())->toBe(0);
    });

    it('refuses without the user\'s yes or with a link target that does not exist', function (): void {
        HutanaSeoServer::tool(ContentCreateBanner::class, ['title' => 'یلدا', 'link_type' => 'deals', 'user_confirmed' => false])->assertHasErrors();
        HutanaSeoServer::tool(ContentCreateBanner::class, ['title' => 'یلدا', 'link_type' => 'collection', 'link_id' => 999999, 'user_confirmed' => true])
            ->assertHasErrors(['banner_refused']);
    });
});

describe('the upload', function (): void {
    it('creates the banner switched off, with its three artworks, title and link from the signed link', function (): void {
        $collection = ProductCollection::factory()->create();

        $this->post(agentBannerLink($collection)['upload_url'], bannerArtworks())
            ->assertCreated()
            ->assertJson(['title' => 'یلدا با پوست شاداب', 'is_active' => false]);

        $banner = Banner::query()->sole();
        expect($banner->isActive())->toBeFalse()
            ->and($banner->getLinkType())->toBe(LinkType::Collection)
            ->and($banner->getLinkId())->toBe($collection->getId())
            ->and($banner->getMedia(Banner::IMAGE_DESKTOP))->toHaveCount(1)
            ->and($banner->getMedia(Banner::IMAGE_TABLET))->toHaveCount(1)
            ->and($banner->getMedia(Banner::IMAGE_MOBILE))->toHaveCount(1);
    });

    it('refuses a link whose title was changed, and a second upload to the same link', function (): void {
        $collection = ProductCollection::factory()->create();
        $url = agentBannerLink($collection)['upload_url'];

        $this->post(str_replace(rawurlencode('یلدا'), rawurlencode('حراج'), $url), bannerArtworks())->assertForbidden();
        $this->post($url, bannerArtworks())->assertCreated();
        $this->post($url, bannerArtworks())->assertStatus(409);

        expect(Banner::query()->count())->toBe(1);
    });

    it('refuses missing or wrongly sized artworks without using up the link', function (): void {
        $url = agentBannerLink(ProductCollection::factory()->create())['upload_url'];

        $this->post($url, [...bannerArtworks(), Banner::IMAGE_MOBILE => testImage(800, 800)])->assertUnprocessable()->assertJson(['code' => 'image_invalid']);
        $this->post($url, [Banner::IMAGE_DESKTOP => testImage(1920, 600)])->assertUnprocessable()->assertJson(['code' => 'banner_refused']);
        expect(Banner::query()->count())->toBe(0);

        $this->post($url, bannerArtworks())->assertCreated();
    });
});
