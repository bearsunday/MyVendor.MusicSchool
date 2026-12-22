<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\TeacherUser;
use Music\School\Service\Dates;
use Music\School\Service\TeacherLessons;

use function checkdate;
use function preg_match;

#[NoHttpCache]
class TeacherWeek extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly TeacherLessons $lessons,
        private readonly Dates $dates,
    ) {
    }

    /** @param string $week A date in the week. Omitted, the week of today */
    #[RequiredRole(TeacherUser::class)]
    #[Link(rel: 'goTeacherWeek', href: 'app://self/teacher-week{?week}')]
    #[Link(rel: 'goLessonNote', href: 'app://self/lesson-note{?lessonId}')]
    #[Link(rel: 'doRecordAttendance', href: 'app://self/attendance{?lessonId,attendance}', method: 'put')]
    #[Link(rel: 'doOfferSlot', href: 'app://self/slot{?lessonDate,startTime}', method: 'put')]
    #[Link(rel: 'doWithdrawSlot', href: 'app://self/slot{?slotId}', method: 'delete')]
    #[Link(rel: 'doRegisterLeave', href: 'app://self/teacher-leave{?leaveDate}', method: 'put')]
    #[Link(rel: 'goTeacherNotebooks', href: 'app://self/teacher-notebooks{?page}')]
    #[Link(rel: 'doLogout', href: 'app://self/logout', method: 'post')]
    #[JsonSchema(schema: 'teacherWeek.json')]
    public function onGet(string $week = ''): static
    {
        $monday = $this->dates->weekStart($this->isDate($week) ? $week : $this->dates->today());
        $last = $this->dates->weekStart($this->dates->horizon());
        $this->body = $this->lessons->week($this->actor->teacher()->teacherId, $monday > $last ? $last : $monday);

        return $this;
    }

    private function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
