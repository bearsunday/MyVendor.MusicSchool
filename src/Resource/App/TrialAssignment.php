<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\LessonCalendar;
use Music\School\Service\PageSlicer;
use Music\School\Service\Responder;

use function array_column;

#[NoHttpCache]
class TrialAssignment extends ResourceObject
{
    private const string TAKEN = 'その時間はもう埋まっています';

    public function __construct(
        private readonly ScheduleQueryInterface $query,
        private readonly ScheduleCommandInterface $command,
        private readonly PeopleQueryInterface $people,
        private readonly LessonCalendar $calendar,
        private readonly PageSlicer $pager,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(params: 'doAssignTrial.json')]
    public function onPut(string $trialRequestId, string $teacherId, string $lessonDate, string $startTime): static
    {
        $position = 0;
        $trial = null;
        foreach ($this->query->trials() as $i => $row) {
            if ($row['trialRequestId'] !== $trialRequestId) {
                continue;
            }

            $position = $i;
            $trial = $row;
        }

        if ($trial === null) {
            return $this->responder->notFound($this, 'その申込は見つかりません');
        }

        if (! isset(array_column($this->people->teachers(), 'teacherName', 'teacherId')[$teacherId])) {
            return $this->responder->notFound($this, 'その講師は見つかりません');
        }

        if ($this->dates->weekday($lessonDate) === 'sun') {
            return $this->responder->conflict($this, '日曜は休みです');
        }

        if ($this->dates->started($lessonDate, $startTime) || $lessonDate > $this->dates->horizon()) {
            return $this->responder->conflict($this, '割り当てられるのは、今から 8 週間先までの時刻です');
        }

        $location = '/trial-requests?page=' . $this->pager->pageOf($position);
        if ($trial['teacherId'] !== null) {
            $same = $trial['teacherId'] === $teacherId && $trial['lessonDate'] === $lessonDate && $trial['startTime'] === $startTime;

            return $same ? $this->responder->seeOther($this, $location) : $this->responder->conflict($this, 'この申込はすでに割り当てられています');
        }

        if ($this->calendar->teacherBusy($teacherId, $lessonDate, $startTime) || ! $this->command->assignTrial($trialRequestId, $teacherId, $lessonDate, $startTime)->isAffected()) {
            return $this->responder->conflict($this, self::TAKEN);
        }

        return $this->responder->seeOther($this, $location);
    }
}
