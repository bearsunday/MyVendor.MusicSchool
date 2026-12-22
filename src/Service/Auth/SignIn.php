<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Closure;
use Music\School\Service\Responder;

use function password_verify;

/** The answer every login shares: the same sentence for an unknown ID and a wrong password. */
final readonly class SignIn
{
    public const string FAILED_MESSAGE = 'IDかパスワードが違います';

    public function __construct(
        private AuthSessionInterface $session,
        private Responder $responder,
    ) {
    }

    /**
     * @param T                                            $ro
     * @param array<string, mixed>|null                    $account The stored person, with `passwordHash`
     * @param Closure(array<string, mixed>): UserInterface $toUser
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function __invoke(ResourceObject $ro, array|null $account, string $password, Closure $toUser, string $home): ResourceObject
    {
        if ($account === null || ! password_verify($password, (string) $account['passwordHash'])) {
            $ro->code = Code::UNAUTHORIZED;
            $ro->body = ['message' => self::FAILED_MESSAGE];

            return $ro;
        }

        $this->session->login($toUser($account));

        return $this->responder->seeOther($ro, $home);
    }
}
