<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface TuitionQueryInterface
{
    /** @return list<array<string, mixed>> */
    #[DbQuery('payment_list')]
    public function payments(): array;
}
