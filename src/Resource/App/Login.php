<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class Login extends ResourceObject
{
    #[Link(rel: 'goLogin', href: 'app://self/login')]
    #[Link(rel: 'doLoginGuardian', href: 'app://self/login-guardian{?loginId,password}', method: 'post')]
    #[Link(rel: 'doLoginTeacher', href: 'app://self/login-teacher{?loginId,password}', method: 'post')]
    #[Link(rel: 'doLoginOffice', href: 'app://self/login-office{?loginId,password}', method: 'post')]
    #[JsonSchema(schema: 'login.json')]
    public function onGet(): static
    {
        $this->body = [];

        return $this;
    }
}
