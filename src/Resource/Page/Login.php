<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Login extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/login')]
    public function onGet(): static
    {
        return $this;
    }
}
