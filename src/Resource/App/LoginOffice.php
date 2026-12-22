<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Auth\SignIn;

#[NoHttpCache]
class LoginOffice extends ResourceObject
{
    public function __construct(
        private readonly PeopleQueryInterface $people,
        private readonly SignIn $signIn,
    ) {
    }

    #[JsonSchema(params: 'doLoginOffice.json')]
    public function onPost(string $loginId, string $password): static
    {
        return ($this->signIn)(
            $this,
            $this->people->officeLogin($loginId),
            $password,
            static fn (array $row): OfficeUser => new OfficeUser((string) $row['officeName']),
            '/students',
        );
    }
}
