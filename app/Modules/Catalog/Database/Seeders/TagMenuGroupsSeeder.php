<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Enums\TagMenuGroup;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Tag;
use Illuminate\Database\Seeder;

/**
 * Puts the first need tags under their «خرید بر اساس نیاز» group (owner, 2026-12-14), by slug. A tag that already has
 * a group, or is missing, is left as it is, so running it again keeps the admin's choices.
 */
final class TagMenuGroupsSeeder extends Seeder
{
    /**
     * @var array<string, TagMenuGroup>
     */
    private const array GROUPS = [
        'dark-spots' => TagMenuGroup::SkinConcern,
        'acne' => TagMenuGroup::SkinConcern,
        'wrinkles' => TagMenuGroup::SkinConcern,
        'dull-skin' => TagMenuGroup::SkinConcern,
        'large-pores' => TagMenuGroup::SkinConcern,
        'oily-skin' => TagMenuGroup::SkinType,
        'dry-skin' => TagMenuGroup::SkinType,
        'sensitive-skin' => TagMenuGroup::SkinType,
        'combination-skin' => TagMenuGroup::SkinType,
        'dehydrated-skin' => TagMenuGroup::SkinType,
        'hair-loss' => TagMenuGroup::Hair,
        'dry-damaged-hair' => TagMenuGroup::Hair,
    ];

    public function run(): void
    {
        $tags = Tag::query()
            ->where(Tag::COLUMN_TYPE, TagType::Need)
            ->whereNull(Tag::COLUMN_MENU_GROUP)
            ->whereIn(Tag::COLUMN_SLUG, array_keys(self::GROUPS))
            ->get();

        foreach ($tags as $tag) {
            $tag->setMenuGroup(self::GROUPS[$tag->getSlug()])->save();
        }
    }
}
