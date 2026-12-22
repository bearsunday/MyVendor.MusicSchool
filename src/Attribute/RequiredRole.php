<?php

declare(strict_types=1);

namespace Music\School\Attribute;

use Attribute;
use Music\School\Service\Auth\UserInterface;

/** Who may call the method: a visitor is answered 401, another kind of user 403. */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class RequiredRole
{
    /** @param class-string<UserInterface> $role */
    public function __construct(
        public string $role,
    ) {
    }
}
