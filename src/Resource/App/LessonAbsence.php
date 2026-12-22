<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Dates;
use Music\School\Service\LessonCalendar;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;

use function rawurlencode;

#[NoHttpCache]
class LessonAbsence extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly StudentRoster $roster,
        private readonly ScheduleCommandInterface $schedule,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[JsonSchema(params: 'doReportAbsence.json')]
    public function onPut(string $lessonId): static
    {
        $lesson = $this->calendar->find($lessonId);
        if ($lesson === null) {
            return $this->responder->notFound($this, 'そのレッスンは見つかりません');
        }

        if ($lesson['guardianId'] !== $this->actor->guardian()->guardianId) {
            return $this->responder->forbidden($this);
        }

        if ($lesson['lessonKind'] !== 'regular') {
            return $this->responder->conflict($this, '振替のレッスンは休めません。取り消してください');
        }

        if ($this->dates->started($lesson['lessonDate'], $lesson['startTime'])) {
            return $this->responder->conflict($this, '始まったレッスンは休めません');
        }

        if (($this->roster->find((string) $lesson['studentId'])['withdrawnOn'] ?? null) !== null) {
            return $this->responder->conflict($this, '退会した生徒は、休みの連絡ができません');
        }

        $this->schedule->reportAbsence($lessonId, $this->dates->timestamp());

        return $this->responder->seeOther($this, '/guardian-schedule?studentId=' . rawurlencode((string) $lesson['studentId']));
    }
}
