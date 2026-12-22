<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\Responder;

#[NoHttpCache]
class Logout extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly Responder $responder,
    ) {
    }

    public function onPost(): static
    {
        $this->session->logout();

        return $this->responder->seeOther($this, '/login');
    }
}
