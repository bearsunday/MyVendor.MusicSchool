<?php

declare(strict_types=1);

namespace Music\School\Service;

use Music\School\Query\PeopleQueryInterface;
use Music\School\Types;

use function array_filter;
use function array_map;
use function array_values;
use function usort;

/**
 * The children of one guardian, in registration order, those who have withdrawn last.
 *
 * @psalm-import-type Row from Types
 */
final readonly class GuardianStudents
{
    public function __construct(
        private PeopleQueryInterface $people,
    ) {
    }

    /** @return list<Row> */
    public function of(string $guardianId): array
    {
        $children = array_values(array_filter(
            $this->people->students(),
            static fn (array $student): bool => $student['guardianId'] === $guardianId,
        ));
        usort($children, static fn (array $a, array $b): int => ($a['withdrawnOn'] !== null) <=> ($b['withdrawnOn'] !== null));

        return $children;
    }

    /**
     * The child the screen is about: the one asked for, or the first. Null when the child is somebody else's.
     *
     * @return Row|null
     */
    public function select(string $guardianId, string $studentId): array|null
    {
        $children = $this->of($guardianId);
        if ($studentId === '') {
            return $children[0] ?? null;
        }

        foreach ($children as $child) {
            if ($child['studentId'] === $studentId) {
                return $child;
            }
        }

        return null;
    }

    /**
     * @param list<Row> $children
     *
     * @return list<array{studentId: string, studentName: string}>
     */
    public function tabs(array $children): array
    {
        return array_map(
            static fn (array $child): array => ['studentId' => $child['studentId'], 'studentName' => $child['studentName']],
            $children,
        );
    }
}
