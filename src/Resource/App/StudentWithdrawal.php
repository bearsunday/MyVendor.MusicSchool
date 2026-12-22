<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\PeopleCommandInterface;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;

#[NoHttpCache]
class StudentWithdrawal extends ResourceObject
{
    public function __construct(
        private readonly StudentRoster $roster,
        private readonly PeopleCommandInterface $people,
        private readonly ScheduleCommandInterface $schedule,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(params: 'doStopLessons.json')]
    public function onPut(string $studentId): static
    {
        if ($this->roster->find($studentId) === null) {
            return $this->responder->notFound($this, 'その生徒は見つかりません');
        }

        $today = $this->dates->today();
        $this->people->stopLesson($studentId, $today);
        $this->people->withdrawStudent($studentId, $today);
        $this->schedule->deleteFutureBookings($studentId, $today);

        return $this->responder->seeOther($this, $this->roster->locate($studentId));
    }
}
