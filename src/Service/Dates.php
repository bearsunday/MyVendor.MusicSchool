<?php

declare(strict_types=1);

namespace Music\School\Service;

use DateTimeImmutable;
use DateTimeZone;

use function checkdate;
use function date;
use function preg_match;
use function strtolower;

/** Dates are `YYYY-MM-DD` and times `HH:MM`, both in Asia/Tokyo. */
final readonly class Dates
{
    public const int LESSON_MINUTES = 30;
    public const int HORIZON_DAYS = 56;
    public const int MAKEUP_DAYS = 14;

    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function today(): string
    {
        return $this->clock->now()->format('Y-m-d');
    }

    /** The moment of the record, in UTC. */
    public function timestamp(): string
    {
        return $this->clock->now()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }

    public function nowTime(): string
    {
        return $this->clock->now()->format('H:i');
    }

    /** The last day that can be viewed or booked. */
    public function horizon(): string
    {
        return $this->addDays($this->today(), self::HORIZON_DAYS);
    }

    public function thisMonth(): string
    {
        return $this->clock->now()->format('Y-m');
    }

    public function addDays(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
    }

    public function addMonths(string $month, int $months): string
    {
        return (new DateTimeImmutable($month . '-01'))->modify(($months >= 0 ? '+' : '') . $months . ' months')->format('Y-m');
    }

    /** @return 'mon'|'tue'|'wed'|'thu'|'fri'|'sat'|'sun' */
    public function weekday(string $date): string
    {
        /** @var 'mon'|'tue'|'wed'|'thu'|'fri'|'sat'|'sun' $day */
        $day = strtolower(date('D', (new DateTimeImmutable($date))->getTimestamp()));

        return $day;
    }

    /** The Monday of the week the date falls in. */
    public function weekStart(string $date): string
    {
        $dow = (int) (new DateTimeImmutable($date))->format('N');

        return $this->addDays($date, 1 - $dow);
    }

    public function endTime(string $startTime): string
    {
        return (new DateTimeImmutable('2000-01-01 ' . $startTime))->modify('+' . self::LESSON_MINUTES . ' minutes')->format('H:i');
    }

    public function started(string $date, string $startTime): bool
    {
        $today = $this->today();

        return $date < $today || ($date === $today && $startTime <= $this->nowTime());
    }

    public function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** A 30 minute start between 10:00 and 19:30. */
    public function isLessonTime(string $startTime): bool
    {
        return preg_match('/^(1[0-9]):(00|30)$/', $startTime) === 1;
    }
}
