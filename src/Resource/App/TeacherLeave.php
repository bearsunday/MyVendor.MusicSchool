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
use Music\School\Service\Responder;

use function rawurlencode;

#[NoHttpCache]
class TeacherLeave extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly ScheduleCommandInterface $schedule,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(TeacherUser::class)]
    #[JsonSchema(params: 'doRegisterLeave.json')]
    public function onPut(string $leaveDate): static
    {
        if ($leaveDate < $this->dates->today() || $leaveDate > $this->dates->horizon()) {
            return $this->responder->conflict($this, '休みを登録できるのは、今日から 8 週間先までの日です');
        }

        $teacherId = $this->actor->teacher()->teacherId;
        $this->schedule->addLeave($teacherId, $leaveDate);
        $this->schedule->deleteUnbookedSlots($teacherId, $leaveDate);

        return $this->responder->seeOther($this, '/teacher-week?week=' . rawurlencode($this->dates->weekStart($leaveDate)));
    }
}
