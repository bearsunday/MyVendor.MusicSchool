<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Music\School\Service\PageAnswer;

class Recitals extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageAnswer $answer,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/recitals')]
    public function onGet(): static
    {
        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $recitalName, string $recitalAt, int $capacity): static
    {
        return $this->answer->copy($this, $this->resource->post('app://self/recitals', ['recitalName' => $recitalName, 'recitalAt' => $recitalAt, 'capacity' => $capacity]));
    }
}
