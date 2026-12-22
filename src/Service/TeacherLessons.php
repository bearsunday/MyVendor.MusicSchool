<?php

declare(strict_types=1);

namespace Music\School\Service;

use Music\School\Query\ScheduleQueryInterface;
use Music\School\Types;

use function array_column;
use function array_filter;
use function array_map;
use function array_values;
use function in_array;
use function substr;
use function usort;

/**
 * What a teacher records on a lesson: attendance and notebook.
 *
 * @psalm-import-type Lesson from Types
 * @psalm-import-type Row from Types
 */
final readonly class TeacherLessons
{
    public const string PRESENT = 'present';
    public const string ABSENT = 'absent';

    public function __construct(
        private LessonCalendar $calendar,
        private ScheduleQueryInterface $schedule,
        private Dates $dates,
    ) {
    }

    /** The recorded attendance. A lesson on leave or reported absent is absent beforehand. */

    /** @param Lesson $lesson */
    public function attendance(array $lesson): string|null
    {
        $recorded = array_column($this->schedule->attendances(), 'attendance', 'lessonId');

        return $recorded[$lesson['lessonId']] ?? ($lesson['lessonStatus'] === 'scheduled' ? null : self::ABSENT);
    }

    /** @return Row|null */
    public function notebook(string $lessonId): array|null
    {
        return array_column($this->schedule->notebooks(), null, 'lessonId')[$lessonId] ?? null;
    }

    /** @return array{week: string, lessons: list<array<string, mixed>>, slots: list<array<string, mixed>>, leaves: list<array<string, mixed>>} */
    public function week(string $teacherId, string $monday): array
    {
        $sunday = $this->dates->addDays($monday, 6);
        $recorded = array_column($this->schedule->attendances(), 'attendance', 'lessonId');
        $written = array_column($this->schedule->notebooks(), 'lessonId');
        $lessons = array_map(static function (array $lesson) use ($recorded, $written): array {
            $attendance = $recorded[$lesson['lessonId']] ?? ($lesson['lessonStatus'] === 'scheduled' ? null : self::ABSENT);

            return [
                'lessonId' => $lesson['lessonId'],
                'lessonDate' => $lesson['lessonDate'],
                'startTime' => $lesson['startTime'],
                'endTime' => $lesson['endTime'],
            ] + ($lesson['studentName'] === null ? [] : ['studentName' => $lesson['studentName']])
                + ($lesson['applicantName'] === null ? [] : ['applicantName' => $lesson['applicantName']])
                + ['lessonKind' => $lesson['lessonKind'], 'lessonStatus' => $lesson['lessonStatus']]
                + ($attendance === null ? [] : ['attendance' => $attendance])
                + ($attendance === self::PRESENT && $lesson['lessonKind'] !== 'trial' ? ['notebookWritten' => in_array($lesson['lessonId'], $written, true)] : []);
        }, $this->calendar->forTeacher($teacherId, $monday, $sunday));

        $bookedBy = [];
        foreach ($lessons as $lesson) {
            if ($lesson['lessonKind'] !== 'makeup') {
                continue;
            }

            $bookedBy[substr($lesson['lessonId'], 2)] = $lesson['studentName'] ?? '';
        }

        $slots = array_map(fn (array $slot): array => [
            'slotId' => $slot['slotId'],
            'lessonDate' => $slot['lessonDate'],
            'startTime' => $slot['startTime'],
            'endTime' => $this->dates->endTime($slot['startTime']),
            'booked' => isset($bookedBy[$slot['slotId']]),
        ] + (isset($bookedBy[$slot['slotId']]) ? ['studentName' => $bookedBy[$slot['slotId']]] : []), array_values(array_filter(
            $this->schedule->slots(),
            static fn (array $slot): bool => $slot['teacherId'] === $teacherId && $slot['lessonDate'] >= $monday && $slot['lessonDate'] <= $sunday,
        )));

        $leaves = array_map(static fn (array $leave): array => ['leaveDate' => $leave['leaveDate']], array_values(array_filter(
            $this->schedule->leaves(),
            static fn (array $leave): bool => $leave['teacherId'] === $teacherId && $leave['leaveDate'] >= $monday && $leave['leaveDate'] <= $sunday,
        )));

        usort($leaves, static fn (array $a, array $b): int => $a['leaveDate'] <=> $b['leaveDate']);

        return ['week' => $monday, 'lessons' => $lessons, 'slots' => $slots, 'leaves' => $leaves];
    }
}
