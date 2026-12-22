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
use Music\School\Service\GuardianNotebooks;
use Music\School\Service\GuardianStudents;
use Music\School\Service\PageSlicer;
use Music\School\Service\Responder;

use function array_map;

#[NoHttpCache]
class Notebooks extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly GuardianStudents $students,
        private readonly GuardianNotebooks $notebooks,
        private readonly PageSlicer $pager,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[Link(rel: 'goNotebookList', href: 'app://self/notebooks{?studentId,page}')]
    #[Link(rel: 'doReplyNotebook', href: 'app://self/notebook-reply{?lessonId,replyBody}', method: 'put')]
    #[Link(rel: 'goGuardianSchedule', href: 'app://self/guardian-schedule{?studentId}')]
    #[JsonSchema(schema: 'notebookList.json')]
    public function onGet(string $studentId = '', int $page = 1): static
    {
        $guardian = $this->actor->guardian();
        $student = $this->students->select($guardian->guardianId, $studentId);
        if ($student === null) {
            return $this->responder->forbidden($this);
        }

        $paged = $this->pager->slice($this->notebooks->of($student['studentId']), $page);
        $this->body = [
            'students' => $this->students->tabs($this->students->of($guardian->guardianId)),
            'studentId' => $student['studentId'],
            'studentName' => $student['studentName'],
            'page' => $paged['page'],
            'lastPage' => $paged['lastPage'],
            'notebooks' => array_map(static fn (array $notebook): array => [
                'lessonId' => $notebook['lessonId'],
                'lessonDate' => $notebook['lessonDate'],
                'teacherName' => $notebook['teacherName'],
                'notebookBody' => $notebook['notebookBody'],
            ] + ($notebook['replyBody'] === null ? [] : ['replyBody' => $notebook['replyBody']]), $paged['rows']),
        ];

        return $this;
    }
}
