<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\LessonCalendar;
use Music\School\Service\MakeupPolicy;
use Music\School\Service\Responder;

use function array_map;

#[NoHttpCache]
class MakeupSlots extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly MakeupPolicy $policy,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[Link(rel: 'doBookMakeup', href: 'app://self/makeup-bookings{?lessonId,slotId}', method: 'post')]
    #[Link(rel: 'goGuardianSchedule', href: 'app://self/guardian-schedule{?studentId}')]
    #[JsonSchema(schema: 'makeupSlots.json')]
    public function onGet(string $lessonId): static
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

        $this->body = [
            'lessonId' => $lessonId,
            'studentId' => $lesson['studentId'],
            'slots' => array_map(static fn (array $slot): array => [
                'slotId' => $slot['slotId'],
                'lessonDate' => $slot['lessonDate'],
                'startTime' => $slot['startTime'],
                'endTime' => $slot['endTime'],
                'teacherName' => $slot['teacherName'],
            ], $this->policy->openSlots($lesson)),
        ];

        return $this;
    }
}
