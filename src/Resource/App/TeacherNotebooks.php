<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\TeacherUser;
use Music\School\Service\Dates;
use Music\School\Service\LessonCalendar;

use function array_column;
use function array_slice;
use function ceil;
use function count;
use function max;
use function min;
use function usort;

#[NoHttpCache]
class TeacherNotebooks extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly ScheduleQueryInterface $query,
        private readonly Dates $dates,
    ) {
    }

    #[RequiredRole(TeacherUser::class)]
    #[Link(rel: 'goTeacherNotebooks', href: 'app://self/teacher-notebooks{?page}')]
    #[Link(rel: 'goTeacherWeek', href: 'app://self/teacher-week{?week}')]
    #[JsonSchema(schema: 'teacherNotebooks.json')]
    public function onGet(int $page = 1): static
    {
        $lessons = array_column($this->calendar->forTeacher($this->actor->teacher()->teacherId, '2000-01-01', $this->dates->today()), null, 'lessonId');
        $notebooks = [];
        foreach ($this->query->notebooks() as $notebook) {
            $lesson = $lessons[$notebook['lessonId']] ?? null;
            if ($lesson === null) {
                continue;
            }

            $notebooks[] = [
                'lessonId' => $lesson['lessonId'],
                'studentName' => (string) $lesson['studentName'],
                'lessonDate' => $lesson['lessonDate'],
                'notebookBody' => $notebook['notebookBody'],
            ] + (($notebook['replyBody'] ?? null) === null ? [] : ['replyBody' => $notebook['replyBody']]);
        }

        usort($notebooks, static fn (array $a, array $b): int => [$b['lessonDate'], $b['lessonId']] <=> [$a['lessonDate'], $a['lessonId']]);
        $lastPage = max(1, (int) ceil(count($notebooks) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'notebooks' => array_slice($notebooks, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
        ];

        return $this;
    }
}
