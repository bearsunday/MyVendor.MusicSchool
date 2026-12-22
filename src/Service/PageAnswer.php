<?php

declare(strict_types=1);

namespace Music\School\Service;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

/** Writes a page's answer to a form from the app resource's answer: the code, the body and where to go next. */
final readonly class PageAnswer
{
    /**
     * A created resource (201) becomes a redirect to its Location, so the form is never submitted twice by a reload.
     *
     * @param T $page
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function copy(ResourceObject $page, ResourceObject $app): ResourceObject
    {
        $page->code = $app->code === Code::CREATED ? Code::SEE_OTHER : $app->code;
        $page->body = $page->code === Code::SEE_OTHER ? [] : $app->body;
        if ($page->code === Code::SEE_OTHER) {
            $page->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $page;
    }
}
