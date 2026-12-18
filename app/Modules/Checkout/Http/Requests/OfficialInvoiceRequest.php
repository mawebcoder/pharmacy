<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Http\Requests;

use App\Modules\Orders\Data\OfficialInvoiceData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * «فاکتور رسمی می‌خواهم» at checkout (owner, 2026-12-19): the company or organisation's name and 11-digit national id
 * are required; the economic code (11 or 12 digits) and a landline or mobile are optional. Persian digits are accepted.
 */
final class OfficialInvoiceRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public static function baseRules(): array
    {
        return [
            'legal_name' => ['required', 'string', 'min:2', 'max:120'],
            'national_id' => ['required', 'regex:/^\d{11}$/'],
            'economic_code' => ['nullable', 'regex:/^\d{11,12}$/'],
            'phone' => ['nullable', 'regex:/^0\d{10}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function validationMessages(): array
    {
        return [
            'legal_name.required' => 'نام شرکت یا سازمان را وارد کنید.',
            'legal_name.min' => 'نام شرکت یا سازمان کوتاه است.',
            'legal_name.max' => 'نام شرکت یا سازمان حداکثر ۱۲۰ حرف است.',
            'national_id.required' => 'شناسه ملی را وارد کنید.',
            'national_id.regex' => 'شناسه ملی ۱۱ رقم است.',
            'economic_code.regex' => 'کد اقتصادی ۱۱ یا ۱۲ رقم است.',
            'phone.regex' => 'شماره تماس را با کد شهر یا به‌صورت موبایل، ۱۱ رقم و با صفر وارد کنید.',
        ];
    }

    /**
     * The submitted values with Latin digits, as the rules expect.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string|null>
     */
    public static function normalized(array $input): array
    {
        return OfficialInvoiceData::fromArray($input)->toArray();
    }

    public function authorize(): bool
    {
        return $this->user('customer') !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return self::baseRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::validationMessages();
    }

    public function toDto(): OfficialInvoiceData
    {
        return OfficialInvoiceData::fromArray($this->validated());
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalized($this->all()));
    }
}
