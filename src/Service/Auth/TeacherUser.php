<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

final readonly class TeacherUser implements UserInterface
{
    public function __construct(
        public string $teacherId,
        public string $teacherName,
    ) {
    }
}
