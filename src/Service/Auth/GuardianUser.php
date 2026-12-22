<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

final readonly class GuardianUser implements UserInterface
{
    public function __construct(
        public string $guardianId,
        public string $guardianName,
    ) {
    }
}
