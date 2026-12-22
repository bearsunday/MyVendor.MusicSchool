<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Music\School\Service\PageAnswer;

class RecitalOrder extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageAnswer $answer,
    ) {
    }

    /** @param array<string, int|string> $performanceOrder order number by student id */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $recitalId, array $performanceOrder = []): static
    {
        return $this->answer->copy($this, $this->resource->put('app://self/recital-order', ['recitalId' => $recitalId, 'performanceOrder' => $performanceOrder]));
    }
}
