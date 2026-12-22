<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface TuitionCommandInterface
{
    /** Fails on a student and month that already have a record. */
    #[DbQuery('payment_add')]
    public function addPayment(string $studentId, string $paymentMonth, int $amount, string $paidDate): AffectedRows;
}
