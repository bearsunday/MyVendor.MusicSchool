<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Music\School\Service\PageAnswer;

class StudentLesson extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageAnswer $answer,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $studentId, string $teacherId, string $weekday, string $startTime): static
    {
        return $this->answer->copy($this, $this->resource->post('app://self/student-lesson', ['studentId' => $studentId, 'teacherId' => $teacherId, 'weekday' => $weekday, 'startTime' => $startTime]));
    }
}
