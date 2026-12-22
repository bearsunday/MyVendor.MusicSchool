<?php

declare(strict_types=1);

namespace Music\School\Service;

use Music\School\Query\PeopleQueryInterface;
use Music\School\Types;

/**
 * The students of the school in registration order, withdrawn ones included.
 *
 * @psalm-import-type Row from Types
 */
final readonly class StudentRoster
{
    public function __construct(
        private PeopleQueryInterface $people,
        private PageSlicer $pager,
    ) {
    }

    /** @return list<Row> */
    public function all(): array
    {
        return $this->people->students();
    }

    /** @return Row|null */
    public function find(string $studentId): array|null
    {
        foreach ($this->all() as $student) {
            if ($student['studentId'] === $studentId) {
                return $student;
            }
        }

        return null;
    }

    /** The roster screen that lists the student. */
    public function locate(string $studentId): string
    {
        foreach ($this->all() as $position => $student) {
            if ($student['studentId'] === $studentId) {
                return '/students?page=' . $this->pager->pageOf($position);
            }
        }

        return '/students';
    }
}
