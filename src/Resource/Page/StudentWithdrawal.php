<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Music\School\Service\PageAnswer;

class StudentWithdrawal extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageAnswer $answer,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $studentId): static
    {
        return $this->answer->copy($this, $this->resource->put('app://self/student-withdrawal', ['studentId' => $studentId]));
    }
}
