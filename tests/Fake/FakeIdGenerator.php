<?php

declare(strict_types=1);

namespace Music\School\Fake;

use Music\School\Service\IdGeneratorInterface;
use Override;

use function sprintf;

/** Sequential ids, so a story names the record it has just made. */
final class FakeIdGenerator implements IdGeneratorInterface
{
    private int $count = 0;

    #[Override]
    public function next(string $prefix): string
    {
        return sprintf('%s-N%02d', $prefix, ++$this->count);
    }
}
