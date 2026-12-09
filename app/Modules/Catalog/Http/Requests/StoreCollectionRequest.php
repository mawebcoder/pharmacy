<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Data\CollectionData;
use App\Modules\Catalog\Enums\CollectionKind;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Rules\CollectionSlugFitsKind;
use App\Modules\Shared\Support\PersianNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation for collections (roadmap S14); the admin form uses baseRules().
 */
final class StoreCollectionRequest extends FormRequest
{
    /**
     * A path on this site, such as /categories/skin-care: a redirect never leaves the site.
     */
    public const string REDIRECT_PATTERN = '#^/(?!/)\S*$#u';

    /**
     * With the collection's kind, the slug must fit it (CollectionSlugFitsKind) and an evergreen collection takes no
     * end date: it is meant to last.
     *
     * @return array<string, list<string|Unique|Enum|CollectionSlugFitsKind>>
     */
    public static function baseRules(?int $collectionId = null, ?CollectionKind $kind = null): array
    {
        $rules = [
            ProductCollection::COLUMN_NAME_FA => ['required', 'string', 'max:255'],
            ProductCollection::COLUMN_NAME_EN => ['nullable', 'string', 'max:255'],
            ProductCollection::COLUMN_SLUG => ['nullable', 'string', 'max:255', 'regex:'.StoreBrandRequest::SLUG_PATTERN, Rule::unique(ProductCollection::class, ProductCollection::COLUMN_SLUG)->ignore($collectionId)],
            ProductCollection::COLUMN_DESCRIPTION => ['nullable', 'string', 'max:2000'],
            ProductCollection::COLUMN_SEO_TITLE => ['nullable', 'string', 'max:255'],
            ProductCollection::COLUMN_SEO_DESCRIPTION => ['nullable', 'string', 'max:500'],
            ProductCollection::COLUMN_KIND => ['nullable', Rule::enum(CollectionKind::class)],
            ProductCollection::COLUMN_NOINDEX => ['boolean'],
            ProductCollection::COLUMN_REDIRECT_TO => ['nullable', 'string', 'max:255', 'regex:'.self::REDIRECT_PATTERN],
            ProductCollection::COLUMN_IS_ACTIVE => ['boolean'],
            ProductCollection::COLUMN_STARTS_AT => ['nullable', 'date'],
            ProductCollection::COLUMN_ENDS_AT => ['nullable', 'date', 'after:'.ProductCollection::COLUMN_STARTS_AT],
            ProductCollection::COLUMN_SORT => ['nullable', 'integer', 'min:0'],
        ];

        if ($kind instanceof CollectionKind) {
            $rules[ProductCollection::COLUMN_SLUG][] = new CollectionSlugFitsKind($kind);
        }

        if ($kind === CollectionKind::Evergreen) {
            $rules[ProductCollection::COLUMN_ENDS_AT] = ['prohibited'];
        }

        return $rules;
    }

    public function authorize(): bool
    {
        $collection = $this->route('collection');

        return $collection instanceof ProductCollection
            ? ($this->user('admin')?->can('update', $collection) ?? false)
            : ($this->user('admin')?->can('create', ProductCollection::class) ?? false);
    }

    /**
     * @return array<string, list<string|Unique|Enum|CollectionSlugFitsKind>>
     */
    public function rules(): array
    {
        $collection = $this->route('collection');

        return self::baseRules(
            $collection instanceof ProductCollection ? $collection->getId() : null,
            CollectionKind::tryFrom((string) $this->input(ProductCollection::COLUMN_KIND)) ?? CollectionKind::Evergreen,
        );
    }

    public function toDto(): CollectionData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return CollectionData::fromArray($validated);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([ProductCollection::COLUMN_NAME_FA => PersianNormalizer::letters(trim((string) $this->input(ProductCollection::COLUMN_NAME_FA)))]);
    }
}
