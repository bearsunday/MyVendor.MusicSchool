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
use Music\School\Service\Auth\TeacherUser;
use Music\School\Service\Dates;
use Music\School\Service\IdGeneratorInterface;
use Music\School\Service\LessonCalendar;
use Music\School\Service\Responder;
use PDOException;

use function array_column;
use function rawurlencode;

#[NoHttpCache]
class Slot extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly ScheduleQueryInterface $query,
        private readonly ScheduleCommandInterface $schedule,
        private readonly IdGeneratorInterface $ids,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(TeacherUser::class)]
    #[JsonSchema(params: 'doOfferSlot.json')]
    public function onPut(string $lessonDate, string $startTime): static
    {
        $teacherId = $this->actor->teacher()->teacherId;
        $location = '/teacher-week?week=' . rawurlencode($this->dates->weekStart($lessonDate));
        foreach ($this->query->slots() as $slot) {
            if ($slot['teacherId'] === $teacherId && $slot['lessonDate'] === $lessonDate && $slot['startTime'] === $startTime) {
                return $this->responder->seeOther($this, $location);
            }
        }

        if ($this->dates->weekday($lessonDate) === 'sun') {
            return $this->responder->conflict($this, '日曜は休みです');
        }

        if ($this->dates->started($lessonDate, $startTime) || $lessonDate > $this->dates->horizon()) {
            return $this->responder->conflict($this, '空き枠を出せるのは、今から 8 週間先までの時刻です');
        }

        if ($this->calendar->teacherBusy($teacherId, $lessonDate, $startTime)) {
            return $this->responder->conflict($this, 'その時刻は、レッスンや休みの予定と重なっています');
        }

        try {
            $this->schedule->addSlot($this->ids->next('sl'), $teacherId, $lessonDate, $startTime);
        } catch (PDOException) {
            // The same time was offered at the same moment: the answer is the one of the first.
        }

        return $this->responder->seeOther($this, $location);
    }

    #[RequiredRole(TeacherUser::class)]
    #[JsonSchema(params: 'doWithdrawSlot.json')]
    public function onDelete(string $slotId): static
    {
        $slot = array_column($this->query->slots(), null, 'slotId')[$slotId] ?? null;
        if ($slot === null) {
            return $this->responder->seeOther($this, '/teacher-week');
        }

        if ($slot['teacherId'] !== $this->actor->teacher()->teacherId) {
            return $this->responder->forbidden($this);
        }

        if (! $this->schedule->deleteSlot($slotId)->isAffected()) {
            return $this->responder->conflict($this, '予約が入った枠は引っ込められません');
        }

        return $this->responder->seeOther($this, '/teacher-week?week=' . rawurlencode($this->dates->weekStart($slot['lessonDate'])));
    }
}
