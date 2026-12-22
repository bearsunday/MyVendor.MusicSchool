<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameter is read by the #[Embed] URI. */
class TeacherWeek extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/teacher-week{?week}')]
    public function onGet(string $week = ''): static
    {
        return $this;
    }
}
