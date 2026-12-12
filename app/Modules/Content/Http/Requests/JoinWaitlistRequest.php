<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Requests;

use App\Modules\Content\Data\WaitlistEntryData;
use App\Modules\Content\Enums\WaitlistSource;
use App\Modules\Content\Models\WaitlistEntry;
use App\Modules\Shared\Rules\IranianMobile;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the waiting-list form (roadmap C5, owner 2026-12-12); the Livewire form applies the same baseRules().
 */
final class JoinWaitlistRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string|IranianMobile>>
     */
    public static function baseRules(): array
    {
        return [
            WaitlistEntry::COLUMN_NAME => ['required', 'string', 'min:2', 'max:80'],
            WaitlistEntry::COLUMN_MOBILE => ['required', 'string', 'max:20', new IranianMobile],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            WaitlistEntry::COLUMN_NAME => 'نام و نام خانوادگی',
            WaitlistEntry::COLUMN_MOBILE => 'شماره موبایل',
        ];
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
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::baseRules();
    }

    public function toDto(): WaitlistEntryData
    {
        $customerId = $this->user('customer')?->getAuthIdentifier();

        return WaitlistEntryData::fromArray($this->validated(), WaitlistSource::Page, $customerId === null ? null : (int) $customerId, $this->ip());
    }
}
