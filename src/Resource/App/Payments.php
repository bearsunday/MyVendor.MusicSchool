<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\TuitionCommandInterface;
use Music\School\Query\TuitionQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;
use PDOException;

use function rawurlencode;
use function substr;

#[NoHttpCache]
class Payments extends ResourceObject
{
    private const string RECORDED = 'その月はすでに記録されています';

    public function __construct(
        private readonly StudentRoster $roster,
        private readonly TuitionQueryInterface $query,
        private readonly TuitionCommandInterface $command,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(schema: 'paymentRef.json', params: 'doRecordPayment.json')]
    public function onPost(string $studentId, string $paymentMonth, int $amount, string $paidDate): static
    {
        $student = $this->roster->find($studentId);
        if ($student === null) {
            return $this->responder->notFound($this, 'その生徒は見つかりません');
        }

        if ($paymentMonth < substr($student['enrolledOn'], 0, 7) || $paymentMonth > $this->dates->thisMonth()) {
            return $this->responder->conflict($this, '記録できるのは、入会した月から今月までです');
        }

        if ($paidDate > $this->dates->today()) {
            return $this->responder->conflict($this, '入金日は今日までです');
        }

        $created = fn (): static => $this->responder->created($this, '/unpaid?month=' . rawurlencode($paymentMonth), ['studentId' => $studentId, 'paymentMonth' => $paymentMonth]);
        foreach ($this->query->payments() as $payment) {
            if ($payment['studentId'] === $studentId && $payment['paymentMonth'] === $paymentMonth) {
                return $payment['amount'] === $amount && $payment['paidDate'] === $paidDate ? $created() : $this->responder->conflict($this, self::RECORDED);
            }
        }

        try {
            $this->command->addPayment($studentId, $paymentMonth, $amount, $paidDate);
        } catch (PDOException) {
            return $this->responder->conflict($this, self::RECORDED);
        }

        return $created();
    }
}
