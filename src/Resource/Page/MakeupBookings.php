<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class MakeupBookings extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $lessonId, string $slotId): static
    {
        $app = $this->resource->post('app://self/makeup-bookings', ['lessonId' => $lessonId, 'slotId' => $slotId]);
        $this->code = $app->code === Code::CREATED ? Code::SEE_OTHER : $app->code;
        $this->body = $app->body;
        if (isset($app->headers[ResponseHeader::LOCATION])) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        if ($this->code !== Code::SEE_OTHER) {
            $this->body = ['lessonId' => $lessonId] + (array) $this->body;
        }

        return $this;
    }
}
