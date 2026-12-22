<?php

declare(strict_types=1);

namespace Music\School\Fake;

use DateTimeImmutable;
use Music\School\Service\ClockInterface;
use Override;

final class FakeClock implements ClockInterface
{
    public const string NOW = '2026-12-22T21:00:00+09:00';

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
