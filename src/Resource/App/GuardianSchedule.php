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
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Dates;
use Music\School\Service\GuardianStudents;
use Music\School\Service\LessonCalendar;
use Music\School\Service\Responder;

use function array_column;
use function array_map;
use function in_array;

#[NoHttpCache]
class GuardianSchedule extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly GuardianStudents $students,
        private readonly LessonCalendar $calendar,
        private readonly ScheduleQueryInterface $schedule,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[Link(rel: 'goGuardianSchedule', href: 'app://self/guardian-schedule{?studentId}')]
    #[Link(rel: 'doReportAbsence', href: 'app://self/lesson-absence{?lessonId}', method: 'put')]
    #[Link(rel: 'goMakeupSlots', href: 'app://self/makeup-slots{?lessonId}')]
    #[Link(rel: 'doCancelMakeup', href: 'app://self/makeup-booking{?lessonId}', method: 'delete')]
    #[Link(rel: 'goNotebookList', href: 'app://self/notebooks{?studentId}')]
    #[Link(rel: 'goGuardianRecitals', href: 'app://self/guardian-recitals{?studentId}')]
    #[Link(rel: 'goTuitionRecord', href: 'app://self/tuition{?studentId}')]
    #[Link(rel: 'doLogout', href: 'app://self/logout', method: 'post')]
    #[JsonSchema(schema: 'guardianSchedule.json')]
    public function onGet(string $studentId = ''): static
    {
        $guardian = $this->actor->guardian();
        $student = $this->students->select($guardian->guardianId, $studentId);
        if ($student === null) {
            return $this->responder->forbidden($this);
        }

        $lessons = $student['withdrawnOn'] === null ? $this->calendar->forStudent($student['studentId'], $this->dates->today(), $this->dates->horizon()) : [];
        $madeUp = array_column($this->schedule->bookings(), 'originLessonId');
        $this->body = [
            'students' => $this->students->tabs($this->students->of($guardian->guardianId)),
            'studentId' => $student['studentId'],
            'studentName' => $student['studentName'],
            'lessons' => array_map(fn (array $lesson): array => [
                'lessonId' => $lesson['lessonId'],
                'lessonDate' => $lesson['lessonDate'],
                'startTime' => $lesson['startTime'],
                'endTime' => $lesson['endTime'],
                'teacherName' => $lesson['teacherName'],
                'lessonKind' => $lesson['lessonKind'],
                'lessonStatus' => $lesson['lessonStatus'],
            ] + ($lesson['lessonStatus'] === 'scheduled' || in_array($lesson['lessonId'], $madeUp, true) ? [] : ['makeupUntil' => $this->dates->addDays($lesson['lessonDate'], Dates::MAKEUP_DAYS)]), $lessons),
        ];

        return $this;
    }
}
