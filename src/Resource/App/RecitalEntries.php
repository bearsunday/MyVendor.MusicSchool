<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\RecitalQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;

use function array_column;
use function array_filter;
use function array_map;
use function array_values;
use function usort;

#[NoHttpCache]
class RecitalEntries extends ResourceObject
{
    public function __construct(
        private readonly RecitalQueryInterface $query,
        private readonly StudentRoster $roster,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[Link(rel: 'goOfficeRecitals', href: 'app://self/recitals')]
    #[Link(rel: 'doOrderRecital', href: 'app://self/recital-order{?recitalId}', method: 'put')]
    #[JsonSchema(schema: 'recitalEntries.json')]
    public function onGet(string $recitalId = ''): static
    {
        $recital = array_column($this->query->recitals(), null, 'recitalId')[$recitalId] ?? null;
        if ($recital === null) {
            return $this->responder->notFound($this, 'その発表会は見つかりません');
        }

        $names = array_column($this->roster->all(), 'studentName', 'studentId');
        $entries = array_values(array_filter($this->query->entries(), static fn (array $entry): bool => $entry['recitalId'] === $recitalId));
        $ordered = array_values(array_filter($entries, static fn (array $entry): bool => $entry['performanceOrder'] !== null));
        $undecided = array_values(array_filter($entries, static fn (array $entry): bool => $entry['performanceOrder'] === null));
        usort($ordered, static fn (array $a, array $b): int => $a['performanceOrder'] <=> $b['performanceOrder']);

        $this->body = [
            'recitalId' => $recitalId,
            'recitalName' => $recital['recitalName'],
            'entries' => array_map(static fn (array $entry): array => [
                'studentId' => $entry['studentId'],
                'studentName' => $names[$entry['studentId']],
            ] + ($entry['performanceOrder'] === null ? [] : ['performanceOrder' => $entry['performanceOrder']]), [...$ordered, ...$undecided]),
        ];

        return $this;
    }
}
