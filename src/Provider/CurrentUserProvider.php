<?php

declare(strict_types=1);

namespace Music\School\Provider;

use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\Auth\UserInterface;
use Override;
use Ray\Di\ProviderInterface;

/** @implements ProviderInterface<UserInterface> */
final readonly class CurrentUserProvider implements ProviderInterface
{
    public function __construct(
        private AuthSessionInterface $session,
    ) {
    }

    #[Override]
    public function get(): UserInterface
    {
        return $this->session->currentUser();
    }
}
