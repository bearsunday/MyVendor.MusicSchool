<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameters are read by the #[Embed] URI. */
class GuardianRecitals extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/guardian-recitals{?studentId}')]
    public function onGet(string $studentId = ''): static
    {
        return $this;
    }
}
