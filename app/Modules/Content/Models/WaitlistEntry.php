<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Content\Database\Factories\WaitlistEntryFactory;
use App\Modules\Content\Enums\WaitlistSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Someone on the waiting list before launch (owner, 2026-12-12), listed for staff in «لیست انتظار» so they can be sent
 * an SMS when Hutana starts selling. One row per mobile; joining again updates the name.
 */
final class WaitlistEntry extends Model
{
    /** @use HasFactory<WaitlistEntryFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_CUSTOMER_ID = 'customer_id';

    public const string COLUMN_NAME = 'name';

    public const string COLUMN_MOBILE = 'mobile';

    public const string COLUMN_SOURCE = 'source';

    public const string COLUMN_IP_ADDRESS = 'ip_address';

    public const string COLUMN_NOTIFIED_AT = 'notified_at';

    public const string COLUMN_CREATED_AT = 'created_at';

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getCustomerId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_CUSTOMER_ID);

        return $value === null ? null : (int) $value;
    }

    public function setCustomerId(?int $customerId): static
    {
        return $this->setAttribute(self::COLUMN_CUSTOMER_ID, $customerId);
    }

    public function getName(): string
    {
        return (string) $this->getAttribute(self::COLUMN_NAME);
    }

    public function setName(string $name): static
    {
        return $this->setAttribute(self::COLUMN_NAME, $name);
    }

    public function getMobile(): string
    {
        return (string) $this->getAttribute(self::COLUMN_MOBILE);
    }

    public function setMobile(string $mobile): static
    {
        return $this->setAttribute(self::COLUMN_MOBILE, $mobile);
    }

    public function getSource(): WaitlistSource
    {
        return $this->getAttribute(self::COLUMN_SOURCE);
    }

    public function setSource(WaitlistSource $source): static
    {
        return $this->setAttribute(self::COLUMN_SOURCE, $source);
    }

    public function getIpAddress(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_IP_ADDRESS);

        return $value === null ? null : (string) $value;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        return $this->setAttribute(self::COLUMN_IP_ADDRESS, $ipAddress);
    }

    public function getNotifiedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_NOTIFIED_AT);
    }

    public function setNotifiedAt(?Carbon $notifiedAt): static
    {
        return $this->setAttribute(self::COLUMN_NOTIFIED_AT, $notifiedAt);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_SOURCE => WaitlistSource::class,
            self::COLUMN_NOTIFIED_AT => 'datetime',
        ];
    }
}
