<?php

declare(strict_types=1);

namespace Music\School\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Music\School\Service\PageAnswer;

class Payments extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageAnswer $answer,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $studentId, string $paymentMonth, int $amount, string $paidDate): static
    {
        return $this->answer->copy($this, $this->resource->post('app://self/payments', ['studentId' => $studentId, 'paymentMonth' => $paymentMonth, 'amount' => $amount, 'paidDate' => $paidDate]));
    }
}
