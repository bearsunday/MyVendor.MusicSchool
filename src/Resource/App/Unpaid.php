<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\TuitionQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\PageSlicer;
use Music\School\Service\StudentRoster;

use function array_filter;
use function array_map;
use function array_values;
use function max;
use function min;
use function preg_match;
use function substr;

#[NoHttpCache]
class Unpaid extends ResourceObject
{
    public function __construct(
        private readonly StudentRoster $roster,
        private readonly TuitionQueryInterface $tuition,
        private readonly PageSlicer $pager,
        private readonly Dates $dates,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[Link(rel: 'goUnpaid', href: 'app://self/unpaid{?month,page}')]
    #[Link(rel: 'doRecordPayment', href: 'app://self/payments', method: 'post')]
    #[Link(rel: 'goStudentList', href: 'app://self/students')]
    #[JsonSchema(schema: 'unpaid.json')]
    public function onGet(string $month = '', int $page = 1): static
    {
        $students = $this->roster->all();
        $thisMonth = $this->dates->thisMonth();
        $first = min([$thisMonth, ...array_map(static fn (array $student): string => substr($student['enrolledOn'], 0, 7), $students)]);
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? min(max($month, $first), $thisMonth) : $thisMonth;

        $paid = [];
        foreach ($this->tuition->payments() as $payment) {
            if ($payment['paymentMonth'] !== $month) {
                continue;
            }

            $paid[$payment['studentId']] = true;
        }

        $cut = $this->pager->slice(array_values(array_filter(
            $students,
            static fn (array $student): bool => substr($student['enrolledOn'], 0, 7) <= $month
                && ($student['withdrawnOn'] === null || substr($student['withdrawnOn'], 0, 7) >= $month)
                && ! isset($paid[$student['studentId']]),
        )), $page);
        $this->body = [
            'month' => $month,
            'page' => $cut['page'],
            'lastPage' => $cut['lastPage'],
            'students' => array_map(static fn (array $student): array => [
                'studentId' => $student['studentId'],
                'studentName' => $student['studentName'],
                'guardianName' => $student['guardianName'],
                'guardianPhone' => $student['guardianPhone'],
            ], $cut['rows']),
        ];

        return $this;
    }
}
