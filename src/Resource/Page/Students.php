<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Music\School\Service\PageAnswer;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameter is read by the #[Embed] URI. */
class Students extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageAnswer $answer,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/students{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $studentName, string $guardianName, string $guardianPhone, string $password = ''): static
    {
        $input = ['studentName' => $studentName, 'guardianName' => $guardianName, 'guardianPhone' => $guardianPhone];

        return $this->answer->copy($this, $this->resource->post('app://self/students', $password === '' ? $input : $input + ['password' => $password]));
    }
}
