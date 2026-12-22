<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

/** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameter is read by the #[Embed] URI. */
class Unpaid extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/unpaid{?month,page}')]
    public function onGet(string $month = '', int $page = 1): static
    {
        return $this;
    }
}
