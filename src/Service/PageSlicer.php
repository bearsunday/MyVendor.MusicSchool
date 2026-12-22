<?php

declare(strict_types=1);

namespace Music\School\Service;

use function array_slice;
use function ceil;
use function count;
use function intdiv;
use function max;
use function min;

/** Cuts a list that keeps growing into pages of 20. A page out of range is rounded to the first or the last. */
final readonly class PageSlicer
{
    public const int PER_PAGE = 20;

    /**
     * @param list<T> $rows
     *
     * @return array{page: int, lastPage: int, rows: list<T>}
     *
     * @template T
     */
    public function slice(array $rows, int $page): array
    {
        $lastPage = max(1, (int) ceil(count($rows) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);

        return ['page' => $page, 'lastPage' => $lastPage, 'rows' => array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE)];
    }

    /** The page the row at the zero-based position falls on. */
    public function pageOf(int $position): int
    {
        return intdiv($position, self::PER_PAGE) + 1;
    }
}
