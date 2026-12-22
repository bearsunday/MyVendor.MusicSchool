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
use Music\School\Service\GuardianNotebooks;
use Music\School\Service\LessonCalendar;
use Music\School\Service\PageSlicer;
use Music\School\Service\Responder;

use function array_column;
use function array_search;
use function http_build_query;

#[NoHttpCache]
class NotebookReply extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly GuardianNotebooks $notebooks,
        private readonly ScheduleCommandInterface $command,
        private readonly PageSlicer $pager,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[JsonSchema(params: 'doReplyNotebook.json')]
    public function onPut(string $lessonId, string $replyBody): static
    {
        $lesson = $this->calendar->find($lessonId);
        if ($lesson === null) {
            return $this->responder->notFound($this, 'そのレッスンは見つかりません');
        }

        if ($lesson['guardianId'] !== $this->actor->guardian()->guardianId) {
            return $this->responder->forbidden($this);
        }

        $studentId = (string) $lesson['studentId'];
        $position = array_search($lessonId, array_column($this->notebooks->of($studentId), 'lessonId'), true);
        if ($position === false) {
            return $this->responder->notFound($this, 'その連絡帳はまだ書かれていません');
        }

        $this->command->replyNotebook($lessonId, $replyBody);

        return $this->responder->seeOther($this, '/notebooks?' . http_build_query(['studentId' => $studentId, 'page' => $this->pager->pageOf($position)]));
    }
}
