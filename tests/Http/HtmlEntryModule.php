<?php

declare(strict_types=1);

namespace Music\School\Http;

use BEAR\Csrf\CsrfTokenInterface;
use Music\School\Fake\FakeClock;
use Music\School\Fake\FakeCsrfToken;
use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\Auth\NativeAuthSession;
use Music\School\Service\ClockInterface;
use Music\School\Story\ActorModule;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/**
 * What tests/Http/html-index.php changes: the date and the CSRF token are fixed, and a request names who is signed in.
 * Without a name the PHP session decides, so a row can log in.
 */
final class HtmlEntryModule extends AbstractModule
{
    /** @param string|null $actor A person of var/fake (`g-01`, `tc-01`, `office`); null leaves the visitor to the session. */
    public function __construct(
        private readonly string|null $actor,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class)->in(Scope::SINGLETON);
        if ($this->actor === null) {
            $this->bind(AuthSessionInterface::class)->to(NativeAuthSession::class)->in(Scope::SINGLETON);

            return;
        }

        $this->install(new ActorModule($this->actor));
    }
}
