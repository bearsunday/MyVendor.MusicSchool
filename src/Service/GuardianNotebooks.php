<?php

declare(strict_types=1);

namespace Music\School\Service;

use Music\School\Query\ScheduleQueryInterface;

use function array_column;
use function array_map;
use function usort;

/** The notebooks the teachers wrote for one student's lessons, newest first. */
final readonly class GuardianNotebooks
{
    public function __construct(
        private LessonCalendar $calendar,
        private ScheduleQueryInterface $schedule,
        private Dates $dates,
    ) {
    }

    /** @return list<array{lessonId: string, lessonDate: string, teacherName: string, notebookBody: string, replyBody: string|null}> */
    public function of(string $studentId): array
    {
        $lessons = array_column($this->calendar->forStudent($studentId, '2000-01-01', $this->dates->today()), null, 'lessonId');
        $notebooks = [];
        foreach ($this->schedule->notebooks() as $notebook) {
            $lesson = $lessons[$notebook['lessonId']] ?? null;
            if ($lesson === null) {
                continue;
            }

            $notebooks[] = [
                'lessonId' => $lesson['lessonId'],
                'lessonDate' => $lesson['lessonDate'],
                'teacherName' => $lesson['teacherName'],
                'notebookBody' => $notebook['notebookBody'],
                'replyBody' => $notebook['replyBody'] ?? null,
                'startTime' => $lesson['startTime'],
            ];
        }

        usort($notebooks, static fn (array $a, array $b): int => [$b['lessonDate'], $b['startTime'], $b['lessonId']] <=> [$a['lessonDate'], $a['startTime'], $a['lessonId']]);

        return array_map(static function (array $notebook): array {
            unset($notebook['startTime']);

            return $notebook;
        }, $notebooks);
    }
}
