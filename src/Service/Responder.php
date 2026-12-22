<?php

declare(strict_types=1);

namespace Music\School\Service;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

/** The failure and write answers every app resource shares. */
final readonly class Responder
{
    public const int CONFLICT = 409;
    public const string FORBIDDEN_MESSAGE = 'この操作はできません';

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function notFound(ResourceObject $ro, string $message): ResourceObject
    {
        $ro->code = Code::NOT_FOUND;
        $ro->body = ['message' => $message];

        return $ro;
    }

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function forbidden(ResourceObject $ro): ResourceObject
    {
        $ro->code = Code::FORBIDDEN;
        $ro->body = ['message' => self::FORBIDDEN_MESSAGE];

        return $ro;
    }

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function conflict(ResourceObject $ro, string $message): ResourceObject
    {
        $ro->code = self::CONFLICT;
        $ro->body = ['message' => $message];

        return $ro;
    }

    /**
     * The answer to a PUT or DELETE: nothing to say, go and look at the screen it changed.
     *
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function seeOther(ResourceObject $ro, string $location): ResourceObject
    {
        $ro->code = Code::SEE_OTHER;
        $ro->headers[ResponseHeader::LOCATION] = $location;
        $ro->body = [];

        return $ro;
    }

    /**
     * @param array<string, mixed> $body
     * @param T                    $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function created(ResourceObject $ro, string $location, array $body): ResourceObject
    {
        $ro->code = Code::CREATED;
        $ro->headers[ResponseHeader::LOCATION] = $location;
        $ro->body = $body;

        return $ro;
    }
}
