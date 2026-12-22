<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface RecitalCommandInterface
{
    /** Fails on a name and date that already have a recital. */
    #[DbQuery('recital_open')]
    public function open(string $recitalId, string $recitalName, string $recitalAt, int $capacity): AffectedRows;

    /** Affects no row when the recital is full or the student has already applied. */
    #[DbQuery('recital_apply')]
    public function apply(string $recitalId, string $studentId): AffectedRows;

    /** Leaves every entry of the recital undecided. */
    #[DbQuery('recital_order_clear')]
    public function clearOrders(string $recitalId): AffectedRows;

    /** Fails on an order number the recital already gave. */
    #[DbQuery('recital_order')]
    public function order(string $recitalId, string $studentId, int|null $performanceOrder): AffectedRows;
}
