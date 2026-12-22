<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Content\Actions\SaveBanner;
use App\Modules\Content\Data\BannerData;
use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Exceptions\BannerChangeRefused;
use App\Modules\Content\Support\AgentBannerUpload;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('content_create_banner')]
#[Description('ADDS A BANNER TO THE ADMIN, SWITCHED OFF (skill hutana-banners). Checks the banner\'s title, link target (link_type plus link_id from the catalog tools, or an https external_url) and schedule, then answers a one-time upload_url valid for 30 minutes. POST the three artworks to it as multipart files desktop (1920×600), tablet (1536×768) and mobile (800×400), JPEG, PNG or WebP, e.g. curl -sS -F desktop=@d.webp -F tablet=@t.webp -F mobile=@m.webp "<upload_url>". The upload creates the banner inactive and answers banner_id and admin_url; an admin places it and switches it on in «بنرها». Nothing is saved before the upload. Call it ONLY after you showed the user the rendered banner and they said yes in chat, with user_confirmed true.')]
final class ContentCreateBanner extends SeoTool
{
    public function handle(Request $request, SaveBanner $saveBanner): Response|ResponseFactory
    {
        $input = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'alt' => ['sometimes', 'string', 'max:255'],
            'link_type' => ['required', 'string', Rule::enum(LinkType::class)],
            'link_id' => ['sometimes', 'nullable', 'integer'],
            'external_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'user_confirmed' => ['required', 'accepted'],
        ]);

        $data = BannerData::fromArray([...$input, 'is_active' => false]);

        try {
            $saveBanner->check($data);
        } catch (BannerChangeRefused $refused) {
            return $this->refused(new SeoProposalRefused('banner_refused', $refused->getMessage()));
        }

        return $this->answer([
            ...AgentBannerUpload::link($data, trim((string) ($input['alt'] ?? $data->title))),
            'files' => ['desktop' => '1920×600', 'tablet' => '1536×768', 'mobile' => '800×400'],
            'creates' => 'an inactive banner; an admin places it and switches it on in «بنرها»',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Persian, as the admin will see it in «بنرها», e.g. «یلدا با پوست شاداب».')->required(),
            'alt' => $schema->string()->description('Persian alt text of the images: what the banner says and shows. Defaults to the title.'),
            'link_type' => $schema->string()->enum(array_map(fn (LinkType $type): string => $type->value, LinkType::cases()))->description('Where a click leads: category, subcategory, collection, brand, tag, product or page need link_id; external needs external_url; the others are site lists.')->required(),
            'link_id' => $schema->integer()->description('The id from catalog_list_* (or the static page id).'),
            'external_url' => $schema->string()->description('https only, for link_type external.'),
            'starts_at' => $schema->string()->description('ISO 8601 with offset, e.g. 2026-12-20T00:00:00+03:30; empty means now.'),
            'ends_at' => $schema->string()->description('ISO 8601 with offset; after starts_at; empty means no end.'),
            'user_confirmed' => $schema->boolean()->description('true only after the user saw the banner and said yes in chat.')->required(),
        ];
    }
}
