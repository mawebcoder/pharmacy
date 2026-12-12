<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\WaitlistEntryData;
use App\Modules\Content\Exceptions\WaitlistRefused;
use App\Modules\Content\Models\WaitlistEntry;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Puts someone on the waiting list before launch (owner, 2026-12-12): one row per mobile, so joining again only updates
 * the name and keeps where and when they first joined. At most 3 sign-ups every 10 minutes from one IP, refused with
 * the minutes to wait (WaitlistRefused). Nobody is texted now; staff send the launch SMS from «لیست انتظار».
 */
final class JoinWaitlist
{
    public const int MAX_SIGNUPS = 3;

    public const int WINDOW_SECONDS = 600;

    /**
     * @throws WaitlistRefused
     */
    #[\NoDiscard]
    public function __invoke(WaitlistEntryData $data): WaitlistEntry
    {
        $key = 'waitlist:ip:'.($data->ipAddress ?? 'unknown');

        if (RateLimiter::tooManyAttempts($key, self::MAX_SIGNUPS)) {
            throw WaitlistRefused::tooMany(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        $entry = WaitlistEntry::query()->where(WaitlistEntry::COLUMN_MOBILE, $data->mobile)->first();

        if ($entry instanceof WaitlistEntry) {
            $entry->setName($data->name)->save();

            return $entry;
        }

        $entry = (new WaitlistEntry)
            ->setCustomerId($data->customerId)
            ->setName($data->name)
            ->setMobile($data->mobile)
            ->setSource($data->source)
            ->setIpAddress($data->ipAddress);
        $entry->save();

        return $entry;
    }
}
