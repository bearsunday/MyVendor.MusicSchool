<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface RecitalQueryInterface
{
    /** @return list<array<string, mixed>> */
    #[DbQuery('recital_list')]
    public function recitals(): array;

    /**
     * In the order students applied.
     *
     * @return list<array<string, mixed>>
     */
    #[DbQuery('recital_entry_list')]
    public function entries(): array;
}
