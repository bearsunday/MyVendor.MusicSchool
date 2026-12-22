<?php

declare(strict_types=1);

namespace Music\School\Module;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use BEAR\Csrf\CsrfTokenInterface;
use Music\School\Fake\FakeAuthSession;
use Music\School\Fake\FakeClock;
use Music\School\Fake\FakeCsrfToken;
use Music\School\Fake\FakeIdGenerator;
use Music\School\Fake\FakeSqlQuery;
use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\ClockInterface;
use Music\School\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/** The `fake` context: var/fake/*.jsonl in memory, a fixed clock, sequential ids and an in-memory session. */
final class FakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind(ExtendedPdoInterface::class)->toInstance(new ExtendedPdo('sqlite::memory:'));
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(AuthSessionInterface::class)->to(FakeAuthSession::class)->in(Scope::SINGLETON);
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class);
    }
}
