<?php

declare(strict_types=1);

namespace Music\School\Service;

interface IdGeneratorInterface
{
    /** @param string $prefix `st`, `tc`, `sl`, `rc` or `tr` */
    public function next(string $prefix): string;
}
