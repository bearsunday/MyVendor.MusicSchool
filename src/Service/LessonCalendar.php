<?php

declare(strict_types=1);

namespace Music\School\Service;

use Music\School\Query\PeopleQueryInterface;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Types;

use function array_column;
use function array_key_exists;
use function in_array;
use function preg_replace;
use function str_starts_with;
use function usort;

/**
 * Weekly lessons are never stored: they are derived from the weekdays assigned to the students.
 * Makeup lessons come from the bookings and trial lessons from the assigned requests.
 *
 * @psalm-import-type Lesson from Types
 */
final readonly class LessonCalendar
{
    public function __construct(
        private PeopleQueryInterface $people,
        private ScheduleQueryInterface $schedule,
        private Dates $dates,
    ) {
    }

    /** @return list<Lesson> The student's weekly and makeup lessons, by date and time */
    public function forStudent(string $studentId, string $from, string $to): array
    {
        return $this->build($from, $to, static fn (array $lesson): bool => $lesson['studentId'] === $studentId);
    }

    /** @return list<Lesson> The teacher's weekly, makeup and trial lessons, by date and time */
    public function forTeacher(string $teacherId, string $from, string $to): array
    {
        return $this->build($from, $to, static fn (array $lesson): bool => $lesson['teacherId'] === $teacherId);
    }

    /** @return Lesson|null */
    public function find(string $lessonId): array|null
    {
        $from = match ($lessonId[0] ?? '') {
            's' => (string) preg_replace('/^s-.+-(\d{4}-\d{2}-\d{2})$/', '$1', $lessonId),
            default => '2000-01-01',
        };
        $to = $from === '2000-01-01' ? '2999-12-31' : $from;
        foreach ($this->build($from, $to, static fn (array $lesson): bool => $lesson['lessonId'] === $lessonId, str_starts_with($lessonId, 's')) as $lesson) {
            return $lesson;
        }

        return null;
    }

    /** Whether the teacher has a lesson, an offered slot, a trial or a leave day at the time. */
    public function teacherBusy(string $teacherId, string $date, string $startTime): bool
    {
        foreach ($this->schedule->leaves() as $leave) {
            if ($leave['teacherId'] === $teacherId && $leave['leaveDate'] === $date) {
                return true;
            }
        }

        foreach ($this->schedule->slots() as $slot) {
            if ($slot['teacherId'] === $teacherId && $slot['lessonDate'] === $date && $slot['startTime'] === $startTime) {
                return true;
            }
        }

        foreach ($this->forTeacher($teacherId, $date, $date) as $lesson) {
            if ($lesson['startTime'] === $startTime) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param callable(Lesson): bool $keep
     *
     * @return list<Lesson>
     */
    private function build(string $from, string $to, callable $keep, bool $withRegular = true): array
    {
        $teachers = array_column($this->people->teachers(), 'teacherName', 'teacherId');
        $students = array_column($this->people->students(), null, 'studentId');
        $leaves = [];
        foreach ($this->schedule->leaves() as $leave) {
            $leaves[$leave['teacherId'] . '|' . $leave['leaveDate']] = true;
        }

        $absences = array_column($this->schedule->absences(), 'lessonId');
        $lessons = [];
        foreach ($withRegular ? $this->people->regularLessons() : [] as $weekly) {
            $last = $weekly['untilDate'] ?? $to;
            $day = $weekly['fromDate'] > $from ? $weekly['fromDate'] : $from;
            for (; $day <= $last && $day <= $to; $day = $this->dates->addDays($day, 1)) {
                if ($this->dates->weekday($day) !== $weekly['weekday']) {
                    continue;
                }

                $student = $students[$weekly['studentId']];
                $lessonId = "s-{$weekly['studentId']}-{$day}";
                $onLeave = array_key_exists($weekly['teacherId'] . '|' . $day, $leaves);
                $lesson = [
                    'lessonId' => $lessonId,
                    'lessonKind' => 'regular',
                    'lessonDate' => $day,
                    'startTime' => $weekly['startTime'],
                    'endTime' => $this->dates->endTime($weekly['startTime']),
                    'teacherId' => $weekly['teacherId'],
                    'teacherName' => $teachers[$weekly['teacherId']],
                    'studentId' => $weekly['studentId'],
                    'studentName' => $student['studentName'],
                    'guardianId' => $student['guardianId'],
                    'applicantName' => null,
                    'lessonStatus' => in_array($lessonId, $absences, true) ? 'absentReported' : ($onLeave ? 'teacherLeave' : 'scheduled'),
                    'slotId' => null,
                    'originLessonId' => null,
                ];
                if (! $keep($lesson)) {
                    continue;
                }

                $lessons[] = $lesson;
            }
        }

        $slots = array_column($this->schedule->slots(), null, 'slotId');
        foreach ($this->schedule->bookings() as $booking) {
            $slot = $slots[$booking['slotId']];
            if ($slot['lessonDate'] < $from || $slot['lessonDate'] > $to) {
                continue;
            }

            $student = $students[$booking['studentId']];
            $lesson = [
                'lessonId' => 'm-' . $booking['slotId'],
                'lessonKind' => 'makeup',
                'lessonDate' => $slot['lessonDate'],
                'startTime' => $slot['startTime'],
                'endTime' => $this->dates->endTime($slot['startTime']),
                'teacherId' => $slot['teacherId'],
                'teacherName' => $teachers[$slot['teacherId']],
                'studentId' => $booking['studentId'],
                'studentName' => $student['studentName'],
                'guardianId' => $student['guardianId'],
                'applicantName' => null,
                'lessonStatus' => array_key_exists($slot['teacherId'] . '|' . $slot['lessonDate'], $leaves) ? 'teacherLeave' : 'scheduled',
                'slotId' => $booking['slotId'],
                'originLessonId' => $booking['originLessonId'],
            ];
            if (! $keep($lesson)) {
                continue;
            }

            $lessons[] = $lesson;
        }

        foreach ($this->schedule->trials() as $trial) {
            if ($trial['teacherId'] === null || $trial['lessonDate'] < $from || $trial['lessonDate'] > $to) {
                continue;
            }

            $lesson = [
                'lessonId' => 't-' . $trial['trialRequestId'],
                'lessonKind' => 'trial',
                'lessonDate' => $trial['lessonDate'],
                'startTime' => $trial['startTime'],
                'endTime' => $this->dates->endTime($trial['startTime']),
                'teacherId' => $trial['teacherId'],
                'teacherName' => $teachers[$trial['teacherId']],
                'studentId' => null,
                'studentName' => null,
                'guardianId' => null,
                'applicantName' => $trial['applicantName'],
                'lessonStatus' => 'scheduled',
                'slotId' => null,
                'originLessonId' => null,
            ];
            if (! $keep($lesson)) {
                continue;
            }

            $lessons[] = $lesson;
        }

        usort($lessons, static fn (array $a, array $b): int => [$a['lessonDate'], $a['startTime']] <=> [$b['lessonDate'], $b['startTime']]);

        return $lessons;
    }
}
