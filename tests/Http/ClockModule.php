<?php

declare(strict_types=1);

namespace Music\School\Http;

use Music\School\Fake\FakeClock;
use Music\School\Service\ClockInterface;
use Override;
use Ray\Di\AbstractModule;

/** The fixed clock of the test database, so that rows about past and future times hold on the server too. */
final class ClockModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(ClockInterface::class)->to(FakeClock::class);
    }
}
