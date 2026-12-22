<?php

declare(strict_types=1);

namespace Music\School\Fake;

use DateTimeImmutable;
use Music\School\Service\ClockInterface;
use Override;
use Ray\Di\AbstractModule;

/** A clock stopped at the given time, for rules that change when a lesson starts. */
final class ClockAtModule extends AbstractModule
{
    public function __construct(
        private readonly string $now,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ClockInterface::class)->toInstance(new class ($this->now) implements ClockInterface {
            public function __construct(
                private readonly string $now,
            ) {
            }

            #[Override]
            public function now(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->now);
            }
        });
    }
}
