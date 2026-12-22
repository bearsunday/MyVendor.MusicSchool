<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\TuitionQueryInterface;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Dates;
use Music\School\Service\GuardianStudents;
use Music\School\Service\PageSlicer;
use Music\School\Service\Responder;

use function array_map;
use function substr;

#[NoHttpCache]
class Tuition extends ResourceObject
{
    public function __construct(
        private readonly Actor $actor,
        private readonly GuardianStudents $students,
        private readonly TuitionQueryInterface $query,
        private readonly PageSlicer $pager,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(GuardianUser::class)]
    #[Link(rel: 'goTuitionRecord', href: 'app://self/tuition{?studentId,page}')]
    #[Link(rel: 'goGuardianSchedule', href: 'app://self/guardian-schedule{?studentId}')]
    #[JsonSchema(schema: 'tuitionRecord.json')]
    public function onGet(string $studentId = '', int $page = 1): static
    {
        $guardian = $this->actor->guardian();
        $student = $this->students->select($guardian->guardianId, $studentId);
        if ($student === null) {
            return $this->responder->forbidden($this);
        }

        $paid = [];
        foreach ($this->query->payments() as $payment) {
            if ($payment['studentId'] !== $student['studentId']) {
                continue;
            }

            $paid[$payment['paymentMonth']] = $payment;
        }

        $last = $student['withdrawnOn'] === null ? $this->dates->thisMonth() : substr($student['withdrawnOn'], 0, 7);
        $months = [];
        for ($month = $last; $month >= substr($student['enrolledOn'], 0, 7); $month = $this->dates->addMonths($month, -1)) {
            $months[] = $month;
        }

        $paged = $this->pager->slice($months, $page);
        $this->body = [
            'students' => $this->students->tabs($this->students->of($guardian->guardianId)),
            'studentId' => $student['studentId'],
            'studentName' => $student['studentName'],
            'page' => $paged['page'],
            'lastPage' => $paged['lastPage'],
            'payments' => array_map(static fn (string $month): array => isset($paid[$month])
                ? ['paymentMonth' => $month, 'paymentState' => 'paid', 'amount' => $paid[$month]['amount'], 'paidDate' => $paid[$month]['paidDate']]
                : ['paymentMonth' => $month, 'paymentState' => 'unpaid'], $paged['rows']),
        ];

        return $this;
    }
}
