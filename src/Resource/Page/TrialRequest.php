<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class TrialRequest extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $applicantName, string $applicantPhone, string $applicantNote = ''): static
    {
        $app = $this->resource->put('app://self/trial-request', $applicantNote === '' ? ['applicantName' => $applicantName, 'applicantPhone' => $applicantPhone] : ['applicantName' => $applicantName, 'applicantPhone' => $applicantPhone, 'applicantNote' => $applicantNote]);
        $this->code = $app->code;
        $this->body = $app->body;
        if (isset($app->headers[ResponseHeader::LOCATION])) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
