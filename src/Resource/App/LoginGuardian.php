<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Auth\SignIn;

#[NoHttpCache]
class LoginGuardian extends ResourceObject
{
    public function __construct(
        private readonly PeopleQueryInterface $people,
        private readonly SignIn $signIn,
    ) {
    }

    #[JsonSchema(params: 'doLoginGuardian.json')]
    public function onPost(string $loginId, string $password): static
    {
        return ($this->signIn)(
            $this,
            $this->people->guardianLogin($loginId),
            $password,
            static fn (array $row): GuardianUser => new GuardianUser((string) $row['guardianId'], (string) $row['guardianName']),
            '/guardian-schedule',
        );
    }
}
