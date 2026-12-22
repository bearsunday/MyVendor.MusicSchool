<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use DateTimeImmutable;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\RecitalCommandInterface;
use Music\School\Query\RecitalQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\IdGeneratorInterface;
use Music\School\Service\Responder;
use PDOException;

use function array_map;
use function substr;
use function usort;

#[NoHttpCache]
class Recitals extends ResourceObject
{
    private const string EXISTS = '同じ名前で同じ日付の発表会はすでにあります';

    public function __construct(
        private readonly RecitalQueryInterface $query,
        private readonly RecitalCommandInterface $command,
        private readonly IdGeneratorInterface $ids,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[Link(rel: 'goOfficeRecitals', href: 'app://self/recitals')]
    #[Link(rel: 'doOpenRecital', href: 'app://self/recitals', method: 'post')]
    #[Link(rel: 'goRecitalEntries', href: 'app://self/recital-entries{?recitalId}')]
    #[Link(rel: 'goStudentList', href: 'app://self/students')]
    #[JsonSchema(schema: 'officeRecitals.json')]
    public function onGet(): static
    {
        $counts = [];
        foreach ($this->query->entries() as $entry) {
            $counts[$entry['recitalId']] = ($counts[$entry['recitalId']] ?? 0) + 1;
        }

        $recitals = $this->query->recitals();
        usort($recitals, static fn (array $a, array $b): int => [$a['recitalAt'], $a['recitalId']] <=> [$b['recitalAt'], $b['recitalId']]);
        $this->body = [
            'recitals' => array_map(static fn (array $recital): array => [
                'recitalId' => $recital['recitalId'],
                'recitalName' => $recital['recitalName'],
                'recitalAt' => $recital['recitalAt'],
                'capacity' => $recital['capacity'],
                'entryCount' => $counts[$recital['recitalId']] ?? 0,
            ], $recitals),
        ];

        return $this;
    }

    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(schema: 'recitalRef.json', params: 'doOpenRecital.json')]
    public function onPost(string $recitalName, string $recitalAt, int $capacity): static
    {
        $held = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $recitalAt);
        if ($held === false || $held->format('Y-m-d\TH:i') !== $recitalAt || substr($recitalAt, 0, 10) <= $this->dates->today()) {
            return $this->responder->conflict($this, '発表会の日付は、明日以降を選んでください');
        }

        foreach ($this->query->recitals() as $recital) {
            if ($recital['recitalName'] === $recitalName && substr($recital['recitalAt'], 0, 10) === substr($recitalAt, 0, 10)) {
                return $this->responder->conflict($this, self::EXISTS);
            }
        }

        $recitalId = $this->ids->next('rc');
        try {
            $this->command->open($recitalId, $recitalName, $recitalAt, $capacity);
        } catch (PDOException) {
            return $this->responder->conflict($this, self::EXISTS);
        }

        return $this->responder->created($this, '/recitals', ['recitalId' => $recitalId]);
    }
}
