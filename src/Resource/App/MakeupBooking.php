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

use function rawurlencode;
use function str_starts_with;

#[NoHttpCache]
class MakeupBooking extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly ScheduleCommandInterface $command,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[JsonSchema(params: 'doCancelMakeup.json')]
    public function onDelete(string $lessonId): static
    {
        $lesson = $this->calendar->find($lessonId);
        if ($lesson === null) {
            return str_starts_with($lessonId, 'm-')
                ? $this->responder->seeOther($this, '/guardian-schedule')
                : $this->responder->notFound($this, 'そのレッスンは見つかりません');
        }

        if ($lesson['guardianId'] !== $this->actor->guardian()->guardianId) {
            return $this->responder->forbidden($this);
        }

        if ($lesson['lessonKind'] !== 'makeup') {
            return $this->responder->conflict($this, '振替のレッスンではありません');
        }

        if ($this->dates->started($lesson['lessonDate'], $lesson['startTime'])) {
            return $this->responder->conflict($this, '始まった振替は取り消せません');
        }

        $this->command->deleteBooking((string) $lesson['slotId']);

        return $this->responder->seeOther($this, '/guardian-schedule?studentId=' . rawurlencode((string) $lesson['studentId']));
    }
}
