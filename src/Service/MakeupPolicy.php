<?php

declare(strict_types=1);

namespace Music\School\Service;

use Music\School\Query\PeopleQueryInterface;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Types;

use function array_column;
use function in_array;

/**
 * The rules of makeup lessons: which lesson may be made up and which slots it may take.
 *
 * @psalm-import-type Lesson from Types
 * @psalm-import-type Row from Types
 */
final readonly class MakeupPolicy
{
    public function __construct(
        private ScheduleQueryInterface $schedule,
        private PeopleQueryInterface $people,
        private Dates $dates,
    ) {
    }

    /**
     * @param Lesson $lesson
     *
     * @return string|null Why the lesson cannot be made up
     */
    public function lessonConflict(array $lesson): string|null
    {
        $withdrawnOn = array_column($this->people->students(), 'withdrawnOn', 'studentId');
        if (($withdrawnOn[(string) $lesson['studentId']] ?? null) !== null) {
            return '退会した生徒は、振替を予約できません';
        }

        if ($lesson['lessonStatus'] === 'scheduled') {
            return '休みの連絡がないレッスンは、振替の対象になりません';
        }

        if (in_array($lesson['lessonId'], array_column($this->schedule->bookings(), 'originLessonId'), true)) {
            return 'このレッスンの振替は、もう予約しています';
        }

        return null;
    }

    /**
     * The slots a missed lesson may take, by date and time: not booked, not started, within 14 days of the lesson.
     *
     * @param Lesson $lesson
     *
     * @return list<Row>
     */
    public function openSlots(array $lesson): array
    {
        $teachers = array_column($this->people->teachers(), 'teacherName', 'teacherId');
        $open = [];
        foreach ($this->schedule->slots() as $slot) {
            if ($this->slotConflict($lesson, $slot) !== null) {
                continue;
            }

            $open[] = $slot + ['endTime' => $this->dates->endTime($slot['startTime']), 'teacherName' => $teachers[$slot['teacherId']]];
        }

        return $open;
    }

    /**
     * @param Lesson $lesson
     * @param Row    $slot
     *
     * @return string|null Why the slot cannot be taken
     */
    public function slotConflict(array $lesson, array $slot): string|null
    {
        if (in_array($slot['slotId'], array_column($this->schedule->bookings(), 'slotId'), true)) {
            return 'その枠はもう埋まりました';
        }

        if ($this->dates->started($slot['lessonDate'], $slot['startTime'])) {
            return '過ぎた枠は選べません';
        }

        if ($slot['lessonDate'] > $this->dates->addDays($lesson['lessonDate'], Dates::MAKEUP_DAYS)) {
            return '休んだ日から 14 日を過ぎた枠は選べません';
        }

        return null;
    }
}
