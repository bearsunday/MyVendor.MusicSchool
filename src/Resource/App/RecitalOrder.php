<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\RecitalCommandInterface;
use Music\School\Query\RecitalQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Responder;
use Ray\AuraSqlModule\Annotation\Transactional;

use function array_column;
use function array_filter;
use function array_unique;
use function count;
use function max;
use function rawurlencode;

#[NoHttpCache]
class RecitalOrder extends ResourceObject
{
    private const string TAKEN = 'その番号はすでに付けています';

    public function __construct(
        private readonly RecitalQueryInterface $query,
        private readonly RecitalCommandInterface $command,
        private readonly Responder $responder,
    ) {
    }

    /**
     * Decides the order of every entry at once; an entry left out or blank stays undecided.
     *
     * @param array<string, int|string> $performanceOrder order number by student id
     */
    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(params: 'doOrderRecital.json')]
    #[Transactional]
    public function onPut(string $recitalId, array $performanceOrder): static
    {
        if (! isset(array_column($this->query->recitals(), null, 'recitalId')[$recitalId])) {
            return $this->responder->notFound($this, 'その発表会は見つかりません');
        }

        $entries = array_filter($this->query->entries(), static fn (array $entry): bool => $entry['recitalId'] === $recitalId);
        $applied = array_column($entries, null, 'studentId');
        $orders = [];
        foreach ($performanceOrder as $studentId => $order) {
            if (! isset($applied[(string) $studentId])) {
                return $this->responder->notFound($this, 'その生徒は申し込んでいません');
            }

            if ($order === '') {
                continue;
            }

            $orders[(string) $studentId] = (int) $order;
        }

        if ($orders !== [] && max($orders) > count($entries)) {
            return $this->responder->conflict($this, '出演順は、1 番から申し込んだ人数までです');
        }

        if (count(array_unique($orders)) < count($orders)) {
            return $this->responder->conflict($this, self::TAKEN);
        }

        $this->command->clearOrders($recitalId);
        foreach ($orders as $studentId => $order) {
            $this->command->order($recitalId, (string) $studentId, $order);
        }

        return $this->responder->seeOther($this, '/recital-entries?recitalId=' . rawurlencode($recitalId));
    }
}
