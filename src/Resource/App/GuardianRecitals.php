<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\RecitalQueryInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Dates;
use Music\School\Service\GuardianStudents;
use Music\School\Service\Responder;

use function array_column;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function in_array;
use function substr;
use function usort;

#[NoHttpCache]
class GuardianRecitals extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly GuardianStudents $students,
        private readonly RecitalQueryInterface $query,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[Link(rel: 'goGuardianRecitals', href: 'app://self/guardian-recitals{?studentId}')]
    #[Link(rel: 'doApplyRecital', href: 'app://self/recital-entry{?recitalId,studentId}', method: 'put')]
    #[Link(rel: 'goGuardianSchedule', href: 'app://self/guardian-schedule{?studentId}')]
    #[JsonSchema(schema: 'guardianRecitals.json')]
    public function onGet(string $studentId = ''): static
    {
        $guardian = $this->actor->guardian();
        $student = $this->students->select($guardian->guardianId, $studentId);
        if ($student === null) {
            return $this->responder->forbidden($this);
        }

        $entries = $this->query->entries();
        $applied = array_column(array_filter($entries, static fn (array $entry): bool => $entry['studentId'] === $student['studentId']), 'recitalId');
        $recitals = array_values(array_filter(
            $this->query->recitals(),
            fn (array $recital): bool => substr($recital['recitalAt'], 0, 10) >= $this->dates->today()
                && ($student['withdrawnOn'] === null || in_array($recital['recitalId'], $applied, true)),
        ));
        usort($recitals, static fn (array $a, array $b): int => [$a['recitalAt'], $a['recitalId']] <=> [$b['recitalAt'], $b['recitalId']]);
        $this->body = [
            'students' => $this->students->tabs($this->students->of($guardian->guardianId)),
            'studentId' => $student['studentId'],
            'studentName' => $student['studentName'],
            'recitals' => array_map(static function (array $recital) use ($entries, $student): array {
                $ofRecital = array_filter($entries, static fn (array $entry): bool => $entry['recitalId'] === $recital['recitalId']);
                $mine = array_values(array_filter($ofRecital, static fn (array $entry): bool => $entry['studentId'] === $student['studentId']))[0] ?? null;

                return [
                    'recitalId' => $recital['recitalId'],
                    'recitalName' => $recital['recitalName'],
                    'recitalAt' => $recital['recitalAt'],
                    'capacity' => $recital['capacity'],
                    'entryCount' => count($ofRecital),
                    'entries' => [
                        [
                            'studentId' => $student['studentId'],
                            'studentName' => $student['studentName'],
                            'applied' => $mine !== null,
                        ] + (($mine['performanceOrder'] ?? null) === null ? [] : ['performanceOrder' => $mine['performanceOrder']]),
                    ],
                ];
            }, $recitals),
        ];

        return $this;
    }
}
