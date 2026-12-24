<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Requests;

use App\Modules\Content\Data\PageData;
use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Enums\PageType;
use App\Modules\Content\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation for a static page (roadmap C5). The Filament form applies the same baseRules(). Slugs are words of
 * letters or digits joined by «-» (Persian letters allowed), unique among all pages, deleted ones included. An article
 * may name a hub (its type and id) and up to six products.
 */
final class SavePageRequest extends FormRequest
{
    public const string SLUG_PATTERN = '/^[\p{Ll}\p{Lo}\p{N}]+(?:-[\p{Ll}\p{Lo}\p{N}]+)*$/u';

    /**
     * @return array<string, array<int, string|Unique|Enum|Exists>>
     */
    public static function baseRules(?int $pageId = null): array
    {
        return [
            Page::COLUMN_TITLE => ['required', 'string', 'max:120'],
            Page::COLUMN_SLUG => ['required', 'string', 'max:120', 'regex:'.self::SLUG_PATTERN, Rule::unique(Page::class, Page::COLUMN_SLUG)->ignore($pageId)],
            Page::COLUMN_BODY => ['nullable', 'string'],
            Page::COLUMN_TYPE => ['sometimes', Rule::enum(PageType::class)],
            Page::COLUMN_IS_ACTIVE => ['boolean'],
            Page::COLUMN_PUBLISHED_AT => ['nullable', 'date'],
            Page::COLUMN_REVIEWER => ['nullable', 'string', 'max:120'],
            Page::COLUMN_READING_MINUTES => ['nullable', 'integer', 'min:1', 'max:'.Page::MAX_READING_MINUTES],
            Page::COLUMN_HUB_TYPE => ['nullable', Rule::enum(PageHubType::class)],
            Page::COLUMN_HUB_ID => ['nullable', 'integer', 'min:1'],
            'products' => ['nullable', 'array', 'max:'.Page::MAX_PRODUCTS],
            'products.*' => ['integer', Rule::exists('products', 'id')],
            Page::COLUMN_SEO_TITLE => ['nullable', 'string', 'max:120'],
            Page::COLUMN_SEO_DESCRIPTION => ['nullable', 'string', 'max:300'],
        ];
    }

    public function authorize(): bool
    {
        $page = $this->route('page');

        return $page instanceof Page
            ? ($this->user('admin')?->can('update', $page) ?? false)
            : ($this->user('admin')?->can('create', Page::class) ?? false);
    }

    /**
     * @return array<string, array<int, string|Unique|Enum|Exists>>
     */
    public function rules(): array
    {
        $page = $this->route('page');

        return self::baseRules($page instanceof Page ? $page->getId() : null);
    }

    public function toDto(): PageData
    {
        return PageData::fromArray($this->validated());
    }
}
