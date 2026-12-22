<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameters are read by the #[Embed] URI. */
class Notebooks extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/notebooks{?studentId,page}')]
    public function onGet(string $studentId = '', int $page = 1): static
    {
        return $this;
    }
}
