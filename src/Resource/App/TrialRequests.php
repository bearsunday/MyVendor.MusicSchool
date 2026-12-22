<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\PageSlicer;

use function array_column;
use function array_map;

#[NoHttpCache]
class TrialRequests extends ResourceObject
{
    public function __construct(
        private readonly ScheduleQueryInterface $schedule,
        private readonly PeopleQueryInterface $people,
        private readonly PageSlicer $pager,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[Link(rel: 'goTrialRequests', href: 'app://self/trial-requests{?page}')]
    #[Link(rel: 'doAssignTrial', href: 'app://self/trial-assignment{?trialRequestId,teacherId,lessonDate,startTime}', method: 'put')]
    #[Link(rel: 'goStudentList', href: 'app://self/students')]
    #[JsonSchema(schema: 'trialRequests.json')]
    public function onGet(int $page = 1): static
    {
        $teachers = array_column($this->people->teachers(), 'teacherName', 'teacherId');
        $cut = $this->pager->slice($this->schedule->trials(), $page);
        $this->body = [
            'page' => $cut['page'],
            'lastPage' => $cut['lastPage'],
            'requests' => array_map(static fn (array $trial): array => [
                'trialRequestId' => $trial['trialRequestId'],
                'applicantName' => $trial['applicantName'],
                'applicantPhone' => $trial['applicantPhone'],
            ] + ($trial['applicantNote'] === null ? [] : ['applicantNote' => $trial['applicantNote']]) + [
                'assigned' => $trial['teacherId'] !== null,
            ] + ($trial['teacherId'] === null ? [] : [
                'teacherName' => $teachers[$trial['teacherId']],
                'lessonDate' => $trial['lessonDate'],
                'startTime' => $trial['startTime'],
            ]), $cut['rows']),
        ];

        return $this;
    }
}
