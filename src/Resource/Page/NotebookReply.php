<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class NotebookReply extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $lessonId, string $replyBody): static
    {
        $app = $this->resource->put('app://self/notebook-reply', ['lessonId' => $lessonId, 'replyBody' => $replyBody]);
        $this->code = $app->code;
        $this->body = $app->body;
        if (isset($app->headers[ResponseHeader::LOCATION])) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
