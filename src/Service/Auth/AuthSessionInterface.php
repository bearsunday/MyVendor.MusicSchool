<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

interface AuthSessionInterface
{
    public function currentUser(): UserInterface;

    /** Starts a new session id, so an id known before the login is of no use. */
    public function login(UserInterface $user): void;

    public function logout(): void;
}
