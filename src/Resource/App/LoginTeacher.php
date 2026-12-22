<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Service\Auth\SignIn;
use Music\School\Service\Auth\TeacherUser;

#[NoHttpCache]
class LoginTeacher extends ResourceObject
{
    public function __construct(
        private readonly PeopleQueryInterface $people,
        private readonly SignIn $signIn,
    ) {
    }

    #[JsonSchema(params: 'doLoginTeacher.json')]
    public function onPost(string $loginId, string $password): static
    {
        return ($this->signIn)(
            $this,
            $this->people->teacherLogin($loginId),
            $password,
            static fn (array $row): TeacherUser => new TeacherUser((string) $row['teacherId'], (string) $row['teacherName']),
            '/teacher-week',
        );
    }
}
