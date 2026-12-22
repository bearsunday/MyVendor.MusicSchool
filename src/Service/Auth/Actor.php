<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

use LogicException;

/** The signed-in user as the role a resource method requires. `RequiredRole` has already refused the others. */
final readonly class Actor
{
    public function __construct(
        private UserInterface $user,
    ) {
    }

    public function guardian(): GuardianUser
    {
        return $this->user instanceof GuardianUser ? $this->user : throw new LogicException('Not a guardian');
    }

    public function teacher(): TeacherUser
    {
        return $this->user instanceof TeacherUser ? $this->user : throw new LogicException('Not a teacher');
    }

    public function office(): OfficeUser
    {
        return $this->user instanceof OfficeUser ? $this->user : throw new LogicException('Not the office');
    }
}
