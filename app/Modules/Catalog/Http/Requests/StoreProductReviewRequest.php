<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Data\ProductReviewData;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Shared\Support\PersianDigits;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for a product comment and its stars (owner, 2026-12-24 and 2026-12-26); the product page's comments section
 * applies the same baseRules().
 */
final class StoreProductReviewRequest extends FormRequest
{
    public const int MIN_LENGTH = 10;

    public const int MAX_LENGTH = 1000;

    /**
     * @return array<string, list<string>>
     */
    public static function baseRules(): array
    {
        return [
            ProductReview::COLUMN_RATING => ['required', 'integer', 'between:'.ProductReview::MIN_RATING.','.ProductReview::MAX_RATING],
            ProductReview::COLUMN_BODY => ['required', 'string', 'min:'.self::MIN_LENGTH, 'max:'.self::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            ProductReview::COLUMN_RATING => 'امتیاز',
            ProductReview::COLUMN_BODY => 'متن نظر',
        ];
    }

    /**
     * Star and length errors, with Persian digits.
     *
     * @return array<string, string>
     */
    public static function fieldMessages(): array
    {
        return [
            ProductReview::COLUMN_RATING.'.required' => 'به این کالا از ۱ تا ۵ ستاره امتیاز دهید.',
            ProductReview::COLUMN_RATING.'.between' => 'به این کالا از ۱ تا ۵ ستاره امتیاز دهید.',
            ProductReview::COLUMN_RATING.'.integer' => 'به این کالا از ۱ تا ۵ ستاره امتیاز دهید.',
            ProductReview::COLUMN_BODY.'.min' => 'متن نظر باید دست‌کم '.PersianDigits::toPersian(self::MIN_LENGTH).' نویسه باشد.',
            ProductReview::COLUMN_BODY.'.max' => 'متن نظر نباید بیشتر از '.PersianDigits::toPersian(self::MAX_LENGTH).' نویسه باشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::fieldMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return self::fieldLabels();
    }

    public function authorize(): bool
    {
        return $this->user('customer') !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::baseRules();
    }

    public function toDto(int $productId): ProductReviewData
    {
        return ProductReviewData::fromArray($this->validated(), $productId, (int) $this->user('customer')?->getAuthIdentifier());
    }
}
