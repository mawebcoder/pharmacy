<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use Carbon\CarbonImmutable;

/**
 * A date range of Search Console data, inclusive. Google's figures settle about three days after the day, so a range
 * ends three days ago unless the agent names its own end.
 */
final readonly class SearchConsolePeriod
{
    public const int SETTLED_DAYS_AGO = 3;

    public function __construct(public CarbonImmutable $start, public CarbonImmutable $end) {}

    public static function lastDays(int $days, ?string $end = null): self
    {
        $last = $end === null ? CarbonImmutable::today()->subDays(self::SETTLED_DAYS_AGO) : CarbonImmutable::parse($end)->startOfDay();

        return new self($last->subDays($days - 1), $last);
    }

    public static function between(?string $start, ?string $end, int $defaultDays = 28): self
    {
        $period = self::lastDays($defaultDays, $end);

        return $start === null ? $period : new self(CarbonImmutable::parse($start)->startOfDay(), $period->end);
    }

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end) + 1;
    }

    /** The same number of days right before this range. */
    public function previous(): self
    {
        return new self($this->start->subDays($this->days()), $this->start->subDay());
    }

    public function yearBefore(): self
    {
        return new self($this->start->subYear(), $this->end->subYear());
    }

    /**
     * @return array{start: string, end: string}
     */
    public function toArray(): array
    {
        return ['start' => $this->start->toDateString(), 'end' => $this->end->toDateString()];
    }
}
