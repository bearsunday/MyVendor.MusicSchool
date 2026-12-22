<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameter is read by the #[Embed] URI. */
class LessonNote extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/lesson-note{?lessonId}')]
    public function onGet(string $lessonId = ''): static
    {
        return $this;
    }
}
