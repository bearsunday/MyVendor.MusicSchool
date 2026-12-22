<?php

declare(strict_types=1);

namespace Music\School\Service;

use DateTimeImmutable;

interface ClockInterface
{
    /** @return DateTimeImmutable The current time in Asia/Tokyo */
    public function now(): DateTimeImmutable;
}
