<?php

declare(strict_types=1);

namespace Music\School\Fake;

use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\Auth\UserInterface;
use Music\School\Service\Auth\Visitor;
use Override;

/** Keeps the signed-in user in memory instead of a PHP session. */
final class FakeAuthSession implements AuthSessionInterface
{
    private UserInterface|null $user = null;

    #[Override]
    public function currentUser(): UserInterface
    {
        return $this->user ?? new Visitor();
    }

    #[Override]
    public function login(UserInterface $user): void
    {
        $this->user = $user;
    }

    #[Override]
    public function logout(): void
    {
        $this->user = null;
    }
}
