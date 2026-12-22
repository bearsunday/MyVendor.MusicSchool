<?php

declare(strict_types=1);

namespace Music\School\Story;

use Aura\Sql\ExtendedPdoInterface;
use BEAR\Csrf\CsrfTokenInterface;
use Music\School\Fake\FakeAuthSession;
use Music\School\Fake\FakeClock;
use Music\School\Fake\FakeCsrfToken;
use Music\School\Fake\FakeIdGenerator;
use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\ClockInterface;
use Music\School\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The SQL of var/db/sql on a copy of the test database, with the clock, ids, session and CSRF token of the `fake` context. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly ExtendedPdoInterface $pdo,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ExtendedPdoInterface::class)->toInstance($this->pdo);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(AuthSessionInterface::class)->to(FakeAuthSession::class)->in(Scope::SINGLETON);
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class);
    }
}
