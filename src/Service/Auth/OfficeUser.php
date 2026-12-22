<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

final readonly class OfficeUser implements UserInterface
{
    public function __construct(
        public string $officeName,
    ) {
    }
}
