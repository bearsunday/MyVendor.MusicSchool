<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class Attendance extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $lessonId, string $attendance): static
    {
        $app = $this->resource->put('app://self/attendance', ['lessonId' => $lessonId, 'attendance' => $attendance]);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
