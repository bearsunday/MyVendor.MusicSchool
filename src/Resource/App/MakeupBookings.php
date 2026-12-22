<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\LessonCalendar;
use Music\School\Service\MakeupPolicy;
use Music\School\Service\Responder;
use PDOException;

use function array_column;
use function rawurlencode;

#[NoHttpCache]
class MakeupBookings extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly MakeupPolicy $policy,
        private readonly ScheduleQueryInterface $query,
        private readonly ScheduleCommandInterface $command,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[JsonSchema(schema: 'makeupBooked.json', params: 'doBookMakeup.json')]
    public function onPost(string $lessonId, string $slotId): static
    {
        $lesson = $this->calendar->find($lessonId);
        if ($lesson === null) {
            return $this->responder->notFound($this, 'そのレッスンは見つかりません');
        }

        if ($lesson['guardianId'] !== $this->actor->guardian()->guardianId) {
            return $this->responder->forbidden($this);
        }

        $conflict = $this->policy->lessonConflict($lesson);
        if ($conflict !== null) {
            return $this->responder->conflict($this, $conflict);
        }

        $slot = array_column($this->query->slots(), null, 'slotId')[$slotId] ?? null;
        if ($slot === null) {
            return $this->responder->notFound($this, 'その枠は見つかりません');
        }

        $conflict = $this->policy->slotConflict($lesson, $slot);
        if ($conflict !== null) {
            return $this->responder->conflict($this, $conflict);
        }

        try {
            $this->command->addBooking($slotId, $lessonId, (string) $lesson['studentId']);
        } catch (PDOException) {
            return $this->responder->conflict($this, 'その枠はもう埋まりました');
        }

        return $this->responder->created($this, '/guardian-schedule?studentId=' . rawurlencode((string) $lesson['studentId']), ['lessonId' => 'm-' . $slotId]);
    }
}
