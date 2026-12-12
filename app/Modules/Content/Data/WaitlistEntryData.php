<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use App\Modules\Content\Enums\WaitlistSource;
use App\Modules\Content\Models\WaitlistEntry;
use App\Modules\Shared\Support\IranMobile;
use App\Modules\Shared\Support\PersianNormalizer;

/**
 * A waiting-list sign-up: the name as plain text (tags stripped), the mobile normalised to 09….
 */
final readonly class WaitlistEntryData
{
    public function __construct(
        public string $name,
        public string $mobile,
        public WaitlistSource $source,
        public ?int $customerId,
        public ?string $ipAddress,
    ) {}

    /**
     * @param  array<string, mixed>  $data  keys are WaitlistEntry::COLUMN_NAME and COLUMN_MOBILE
     */
    public static function fromArray(array $data, WaitlistSource $source, ?int $customerId = null, ?string $ipAddress = null): self
    {
        $mobile = (string) ($data[WaitlistEntry::COLUMN_MOBILE] ?? '');

        return new self(
            name: PersianNormalizer::normalize(trim(strip_tags((string) ($data[WaitlistEntry::COLUMN_NAME] ?? '')))),
            mobile: IranMobile::normalize($mobile) ?? $mobile,
            source: $source,
            customerId: $customerId,
            ipAddress: $ipAddress,
        );
    }
}
