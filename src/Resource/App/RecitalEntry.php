<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\RecitalCommandInterface;
use Music\School\Query\RecitalQueryInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Dates;
use Music\School\Service\GuardianStudents;
use Music\School\Service\Responder;

use function array_column;
use function array_filter;
use function array_key_first;
use function count;
use function rawurlencode;
use function substr;

#[NoHttpCache]
class RecitalEntry extends ResourceObject
{
    private const string FULL = '定員に達しました';

    public function __construct(
        private readonly Actor $actor,
        private readonly GuardianStudents $students,
        private readonly RecitalQueryInterface $query,
        private readonly RecitalCommandInterface $command,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[JsonSchema(params: 'doApplyRecital.json')]
    public function onPut(string $recitalId, string $studentId): static
    {
        $student = $this->students->select($this->actor->guardian()->guardianId, $studentId);
        if ($student === null) {
            return $this->responder->forbidden($this);
        }

        $recital = array_column($this->query->recitals(), null, 'recitalId')[$recitalId] ?? null;
        if ($recital === null) {
            return $this->responder->notFound($this, 'その発表会は見つかりません');
        }

        if (substr($recital['recitalAt'], 0, 10) < $this->dates->today()) {
            return $this->responder->conflict($this, '発表会の受付は終わりました');
        }

        $location = '/guardian-recitals?studentId=' . rawurlencode($student['studentId']);
        $entries = array_filter($this->query->entries(), static fn (array $entry): bool => $entry['recitalId'] === $recitalId);
        if (array_key_first(array_filter($entries, static fn (array $entry): bool => $entry['studentId'] === $student['studentId'])) !== null) {
            return $this->responder->seeOther($this, $location);
        }

        if ($student['withdrawnOn'] !== null) {
            return $this->responder->conflict($this, '退会した生徒は、発表会に申し込めません');
        }

        if (count($entries) >= $recital['capacity'] || ! $this->command->apply($recitalId, $student['studentId'])->isAffected()) {
            return $this->responder->conflict($this, self::FULL);
        }

        return $this->responder->seeOther($this, $location);
    }
}
