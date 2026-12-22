<?php
/**
 * The inside of a `<time>` for a date: 12月24日（木）, with the year only when it is not this year, and the time when the value has one.
 *
 * @var string $date YYYY-MM-DD or YYYY-MM-DDTHH:MM
 */
$day = new DateTimeImmutable($date);
$weekday = (int) $day->format('w');
$weekdayClass = match ($weekday) {
    6 => ' is-sat',
    0 => ' is-sun',
    default => '',
};
$showYear = $day->format('Y') !== substr($this->today(), 0, 4);
?>
<?php if ($showYear): ?><span class="day-year">{{h $day->format('Y') }}年</span><?php endif ?><span class="day-month">{{h $day->format('n') }}月</span><span class="day-num">{{h $day->format('j') }}日</span><span class="day-week{{h $weekdayClass }}">（{{h ['日', '月', '火', '水', '木', '金', '土'][$weekday] }}）</span><?php if (strlen($date) > 10): ?><span class="day-time">{{h $day->format('G:i') }}</span><?php endif ?>
