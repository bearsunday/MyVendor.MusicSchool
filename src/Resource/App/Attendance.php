<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\TeacherUser;
use Music\School\Service\Dates;
use Music\School\Service\LessonCalendar;
use Music\School\Service\Responder;
use Music\School\Service\TeacherLessons;

use function rawurlencode;

#[NoHttpCache]
class Attendance extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly ScheduleCommandInterface $schedule,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(TeacherUser::class)]
    #[JsonSchema(params: 'doRecordAttendance.json')]
    public function onPut(string $lessonId, string $attendance): static
    {
        $lesson = $this->calendar->find($lessonId);
        if ($lesson === null) {
            return $this->responder->notFound($this, 'そのレッスンは見つかりません');
        }

        if ($lesson['teacherId'] !== $this->actor->teacher()->teacherId) {
            return $this->responder->forbidden($this);
        }

        if (! $this->dates->started($lesson['lessonDate'], $lesson['startTime'])) {
            return $this->responder->conflict($this, '出欠を書けるのは、始まったレッスンだけです');
        }

        if ($attendance === TeacherLessons::PRESENT && $lesson['lessonStatus'] !== 'scheduled') {
            return $this->responder->conflict($this, '休みのレッスンを出席にはできません');
        }

        $this->schedule->recordAttendance($lessonId, $attendance);

        return $this->responder->seeOther($this, '/teacher-week?week=' . rawurlencode($this->dates->weekStart($lesson['lessonDate'])));
    }
}
