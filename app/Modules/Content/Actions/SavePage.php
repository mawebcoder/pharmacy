<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\PageData;
use App\Modules\Content\Enums\PageType;
use App\Modules\Content\Jobs\ConvertPageImages;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\PageImages;
use Illuminate\Support\Carbon;

/**
 * Creates or updates a static page (roadmap D3.6, S29). The body arrives cleaned (PageData → PageHtml) and is cleaned
 * again when shown (PageContent). Its images get their AVIF copies in the background (PageImages). An article gets its
 * publish date the first time it is published, unless the admin set one; its featured products keep the admin's order.
 */
final class SavePage
{
    #[\NoDiscard]
    public function __invoke(PageData $data, ?Page $page = null): Page
    {
        $page ??= new Page;
        $isArticle = $data->type === PageType::Article;
        $publishedAt = $data->publishedAt ?? ($isArticle ? $page->getPublishedAt() : null);

        if ($isArticle && $data->isActive && $publishedAt === null) {
            $publishedAt = Carbon::now();
        }

        $page->setTitle($data->title)
            ->setSlug($data->slug)
            ->setType($data->type)
            ->setBody($data->body)
            ->setIsActive($data->isActive)
            ->setPublishedAt($publishedAt)
            ->setReviewer($data->reviewer)
            ->setReadingMinutes($data->readingMinutes)
            ->setHubType($data->hubType)
            ->setHubId($data->hubId)
            ->setSeoTitle($data->seoTitle)
            ->setSeoDescription($data->seoDescription)
            ->save();

        $page->syncProductIds($data->productIds);

        if (PageImages::hasMissing($page->getBody())) {
            ConvertPageImages::dispatch($page->getId())->afterCommit();
        }

        return $page;
    }
}
