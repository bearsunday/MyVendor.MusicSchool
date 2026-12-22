<?php

declare(strict_types=1);

namespace Music\School\Interceptor;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Service\Auth\UserInterface;
use Music\School\Service\Auth\Visitor;
use Override;
use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

use function assert;

final readonly class RequiredRoleInterceptor implements MethodInterceptor
{
    private const string LOGIN_REQUIRED = 'ログインしてください';
    private const string NOT_ALLOWED = 'この操作はできません';

    public function __construct(
        private UserInterface $user,
    ) {
    }

    /** @param MethodInvocation<object> $invocation */
    #[Override]
    public function invoke(MethodInvocation $invocation): mixed
    {
        $required = $invocation->getMethod()->getAttributes(RequiredRole::class)[0]->newInstance()->role;
        if ($this->user instanceof $required) {
            return $invocation->proceed();
        }

        $ro = $invocation->getThis();
        assert($ro instanceof ResourceObject);
        $visitor = $this->user instanceof Visitor;
        $ro->code = $visitor ? Code::UNAUTHORIZED : Code::FORBIDDEN;
        $ro->body = ['message' => $visitor ? self::LOGIN_REQUIRED : self::NOT_ALLOWED];

        return $ro;
    }
}
