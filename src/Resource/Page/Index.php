<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Music\School\Service\Auth\Home;

class Index extends ResourceObject
{
    public function __construct(
        private readonly Home $home,
    ) {
    }

    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = $this->home->first()['href'];
        $this->view = '';

        return $this;
    }
}
