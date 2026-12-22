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
use Music\School\Service\LessonCalendar;
use Music\School\Service\Responder;
use Music\School\Service\TeacherLessons;

#[NoHttpCache]
class LessonNote extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly LessonCalendar $calendar,
        private readonly TeacherLessons $lessons,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(TeacherUser::class)]
    #[Link(rel: 'doWriteNotebook', href: 'app://self/notebook{?lessonId,notebookBody}', method: 'put')]
    #[Link(rel: 'goTeacherWeek', href: 'app://self/teacher-week{?week}')]
    #[JsonSchema(schema: 'lessonNote.json')]
    public function onGet(string $lessonId): static
    {
        $lesson = $this->calendar->find($lessonId);
        if ($lesson === null) {
            return $this->responder->notFound($this, 'そのレッスンは見つかりません');
        }

        if ($lesson['teacherId'] !== $this->actor->teacher()->teacherId) {
            return $this->responder->forbidden($this);
        }

        if ($lesson['lessonKind'] === 'trial') {
            return $this->responder->conflict($this, '体験レッスンには連絡帳を書けません');
        }

        if ($this->lessons->attendance($lesson) !== TeacherLessons::PRESENT) {
            return $this->responder->conflict($this, '連絡帳を書けるのは、出席になったレッスンだけです');
        }

        $notebook = $this->lessons->notebook($lessonId);
        $this->body = [
            'lessonId' => $lessonId,
            'studentName' => (string) $lesson['studentName'],
            'lessonDate' => $lesson['lessonDate'],
        ] + ($notebook === null ? [] : ['notebookBody' => $notebook['notebookBody']])
            + (($notebook['replyBody'] ?? null) === null ? [] : ['replyBody' => $notebook['replyBody']]);

        return $this;
    }
}
