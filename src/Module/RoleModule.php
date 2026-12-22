<?php

declare(strict_types=1);

namespace Music\School\Module;

use Music\School\Attribute\RequiredRole;
use Music\School\Interceptor\RequiredRoleInterceptor;
use Override;
use Ray\Di\AbstractModule;

/** Puts the role check in front of every method that declares `#[RequiredRole]`. */
final class RoleModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bindInterceptor(
            $this->matcher->any(),
            $this->matcher->annotatedWith(RequiredRole::class),
            [RequiredRoleInterceptor::class],
        );
    }
}
