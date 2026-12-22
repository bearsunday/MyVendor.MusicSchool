<?php

declare(strict_types=1);

namespace Music\School\Fake;

use Override;
use PDOException;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;
use Ray\MediaQuery\ToScalarInterface;

use function array_column;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function dirname;
use function in_array;
use function file;
use function is_file;
use function json_decode;
use function password_hash;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;
use const PASSWORD_BCRYPT;

/**
 * var/fake/*.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * A violation of a unique index is thrown as PDOException, as the real database does.
 *
 * @psalm-type Row = array<string, mixed>
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    public const string PASSWORD = 'music-fake';
    public const string OFFICE_LOGIN_ID = 'office';
    public const string OFFICE_NAME = '事務';

    /** @var array<string, list<Row>> */
    private array $tables = [];

    private string|null $passwordHash = null;

    public function __construct()
    {
        $dir = dirname(__DIR__, 2) . '/var/fake';
        foreach (['teacher', 'guardian', 'student', 'studentLesson', 'teacherLeave', 'slot', 'booking', 'absence', 'attendanceRecord', 'notebook', 'trialRequest', 'recital', 'recitalEntry', 'payment'] as $table) {
            $this->tables[$table] = $this->load($dir . '/' . $table . '.jsonl');
        }
    }

    /** @return list<Row> */
    private function load(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        return array_map(
            static fn (string $line): array => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array|null
    {
        return match ($sqlId) {
            'login_guardian' => $this->guardianLogin((string) $values['guardianPhone']),
            'guardian_by_phone' => $this->guardianByPhone((string) $values['guardianPhone']),
            'login_teacher' => $this->teacherLogin((string) $values['loginId']),
            'login_office' => $values['loginId'] === self::OFFICE_LOGIN_ID
                ? ['officeName' => self::OFFICE_NAME, 'passwordHash' => $this->hash()]
                : null,
            default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        return match ($sqlId) {
            'teacher_list' => $this->tables['teacher'],
            'student_list' => $this->students(),
            'lesson_regular_list' => $this->tables['studentLesson'],
            'leave_list' => $this->tables['teacherLeave'],
            'slot_list' => $this->slots(),
            'booking_list' => $this->tables['booking'],
            'absence_list' => $this->tables['absence'],
            'attendance_list' => $this->tables['attendanceRecord'],
            'notebook_list' => $this->tables['notebook'],
            'trial_list' => $this->tables['trialRequest'],
            'payment_list' => $this->tables['payment'],
            'recital_list' => $this->tables['recital'],
            'recital_entry_list' => $this->tables['recitalEntry'],
            default => throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $values);
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        if ($postQueryClass !== AffectedRows::class) {
            throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'");
        }

        return new AffectedRows($this->mutate($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->getRowList($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        throw new LogicException('FakeSqlQuery: pages are cut in PHP');
    }

    /** @return list<Row> */
    private function students(): array
    {
        $guardians = [];
        foreach ($this->tables['guardian'] as $guardian) {
            $guardians[$guardian['guardianId']] = $guardian;
        }

        return array_map(
            static fn (array $student): array => $student + [
                'guardianName' => $guardians[$student['guardianId']]['guardianName'],
                'guardianPhone' => $guardians[$student['guardianId']]['guardianPhone'],
            ],
            $this->tables['student'],
        );
    }

    /** @return list<Row> */
    private function slots(): array
    {
        $booked = array_column($this->tables['booking'], 'slotId');
        $slots = array_values(array_filter(
            $this->tables['slot'],
            fn (array $slot): bool => in_array($slot['slotId'], $booked, true)
                || $this->find('teacherLeave', static fn (array $leave): bool => $leave['teacherId'] === $slot['teacherId'] && $leave['leaveDate'] === $slot['lessonDate']) === null,
        ));
        usort($slots, static fn (array $a, array $b): int => [$a['lessonDate'], $a['startTime'], $a['teacherId']] <=> [$b['lessonDate'], $b['startTime'], $b['teacherId']]);

        return $slots;
    }

    private function hash(): string
    {
        return $this->passwordHash ??= password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);
    }

    /** @return Row|null */
    private function guardianLogin(string $phone): array|null
    {
        $guardian = $this->guardianByPhone($phone);

        return $guardian === null ? null : $guardian + ['passwordHash' => $this->hash()];
    }

    /** @return Row|null */
    private function guardianByPhone(string $phone): array|null
    {
        return $this->find('guardian', static fn (array $row): bool => $row['guardianPhone'] === $phone);
    }

    /** @return Row|null */
    private function teacherLogin(string $loginId): array|null
    {
        $teacher = $this->find('teacher', static fn (array $row): bool => $row['teacherId'] === $loginId);

        return $teacher === null ? null : $teacher + ['passwordHash' => $this->hash()];
    }

    /**
     * @param callable(Row): bool $match
     *
     * @return Row|null
     */
    private function find(string $table, callable $match): array|null
    {
        foreach ($this->tables[$table] as $row) {
            if ($match($row)) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        $v = array_map(static fn (mixed $value): mixed => $value instanceof ToScalarInterface ? $value->toScalar() : $value, $values);

        return match ($sqlId) {
            'guardian_add' => $this->insert('guardian', ['guardianId' => $v['guardianId'], 'guardianName' => $v['guardianName'], 'guardianPhone' => $v['guardianPhone']], ['guardianPhone']),
            'student_add' => $this->insert('student', ['studentId' => $v['studentId'], 'studentName' => $v['studentName'], 'guardianId' => $v['guardianId'], 'enrolledOn' => $v['enrolledOn'], 'withdrawnOn' => null], ['guardianId', 'studentName', 'withdrawnOn']),
            'lesson_assign' => $this->assignLesson($v),
            'lesson_stop' => $this->update('studentLesson', static fn (array $r): bool => $r['studentId'] === $v['studentId'] && $r['untilDate'] === null, ['untilDate' => $v['untilDate']]),
            'student_withdraw' => $this->update('student', static fn (array $r): bool => $r['studentId'] === $v['studentId'] && $r['withdrawnOn'] === null, ['withdrawnOn' => $v['withdrawnOn']]),
            'trial_apply' => $this->applyTrial($v),
            'trial_assign' => $this->update('trialRequest', static fn (array $r): bool => $r['trialRequestId'] === $v['trialRequestId'] && $r['teacherId'] === null, ['teacherId' => $v['teacherId'], 'lessonDate' => $v['lessonDate'], 'startTime' => $v['startTime']]),
            'absence_report' => $this->insertIgnore('absence', ['lessonId' => $v['lessonId']], ['lessonId']),
            'booking_add' => $this->insert('booking', ['slotId' => $v['slotId'], 'originLessonId' => $v['originLessonId'], 'studentId' => $v['studentId']], ['slotId'], ['originLessonId']),
            'booking_delete' => $this->delete('booking', static fn (array $r): bool => $r['slotId'] === $v['slotId']),
            'booking_delete_future' => $this->deleteFutureBookings($v),
            'slot_add' => $this->insert('slot', ['slotId' => $v['slotId'], 'teacherId' => $v['teacherId'], 'lessonDate' => $v['lessonDate'], 'startTime' => $v['startTime']], ['slotId'], ['teacherId', 'lessonDate', 'startTime']),
            'slot_delete' => $this->deleteSlots(static fn (array $r): bool => $r['slotId'] === $v['slotId']),
            'slot_delete_by_leave' => $this->deleteSlots(static fn (array $r): bool => $r['teacherId'] === $v['teacherId'] && $r['lessonDate'] === $v['leaveDate']),
            'leave_add' => $this->insertIgnore('teacherLeave', ['teacherId' => $v['teacherId'], 'leaveDate' => $v['leaveDate']], ['teacherId', 'leaveDate']),
            'attendance_record' => $this->upsert('attendanceRecord', 'lessonId', $v['lessonId'], ['attendance' => $v['attendance']]),
            'notebook_write' => $this->upsert('notebook', 'lessonId', $v['lessonId'], ['notebookBody' => $v['notebookBody']], ['replyBody' => null]),
            'notebook_reply' => $this->update('notebook', static fn (array $r): bool => $r['lessonId'] === $v['lessonId'], ['replyBody' => $v['replyBody']]),
            'payment_add' => $this->insert('payment', ['studentId' => $v['studentId'], 'paymentMonth' => $v['paymentMonth'], 'amount' => $v['amount'], 'paidDate' => $v['paidDate']], ['studentId', 'paymentMonth']),
            'recital_open' => $this->insert('recital', ['recitalId' => $v['recitalId'], 'recitalName' => $v['recitalName'], 'recitalAt' => $v['recitalAt'], 'capacity' => $v['capacity']], ['recitalId'], ['recitalName', 'recitalAt']),
            'recital_apply' => $this->applyRecital($v),
            'recital_order_clear' => $this->update('recitalEntry', static fn (array $e): bool => $e['recitalId'] === $v['recitalId'], ['performanceOrder' => null]),
            'recital_order' => $this->orderRecital($v),
            default => throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'"),
        };
    }

    /**
     * @param Row                $row
     * @param list<string>       ...$uniques Each list of columns is a unique index
     */
    private function insert(string $table, array $row, array ...$uniques): int
    {
        foreach ($uniques as $columns) {
            if ($this->find($table, fn (array $r): bool => $this->same($r, $row, $columns)) !== null) {
                throw new PDOException("UNIQUE constraint failed: {$table}." . $columns[0]);
            }
        }

        $this->tables[$table][] = $row;

        return 1;
    }

    /**
     * @param Row          $row
     * @param list<string> $columns
     */
    private function insertIgnore(string $table, array $row, array $columns): int
    {
        if ($this->find($table, fn (array $r): bool => $this->same($r, $row, $columns)) !== null) {
            return 0;
        }

        $this->tables[$table][] = $row;

        return 1;
    }

    /**
     * @param Row          $a
     * @param Row          $b
     * @param list<string> $columns
     */
    private function same(array $a, array $b, array $columns): bool
    {
        foreach ($columns as $column) {
            if ($a[$column] !== $b[$column]) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param callable(Row): bool $match
     * @param Row                 $set
     */
    private function update(string $table, callable $match, array $set): int
    {
        $count = 0;
        foreach ($this->tables[$table] as $i => $row) {
            if ($match($row)) {
                $this->tables[$table][$i] = $set + $row;
                $count++;
            }
        }

        return $count;
    }

    /** @param callable(Row): bool $match */
    private function delete(string $table, callable $match): int
    {
        $before = count($this->tables[$table]);
        $this->tables[$table] = array_values(array_filter($this->tables[$table], static fn (array $r): bool => ! $match($r)));

        return $before - count($this->tables[$table]);
    }

    /**
     * @param Row $set
     * @param Row $defaults
     */
    private function upsert(string $table, string $key, mixed $id, array $set, array $defaults = []): int
    {
        if ($this->update($table, static fn (array $r): bool => $r[$key] === $id, $set) > 0) {
            return 1;
        }

        $this->tables[$table][] = [$key => $id] + $set + $defaults;

        return 1;
    }

    /** @param Row $v */
    private function assignLesson(array $v): int
    {
        $row = ['studentId' => $v['studentId'], 'teacherId' => $v['teacherId'], 'weekday' => $v['weekday'], 'startTime' => $v['startTime'], 'fromDate' => $v['fromDate'], 'untilDate' => null];
        $open = static fn (array $r): bool => $r['untilDate'] === null;
        foreach ($this->tables['studentLesson'] as $r) {
            if ($open($r) && ($r['studentId'] === $v['studentId'] || ($r['teacherId'] === $v['teacherId'] && $r['weekday'] === $v['weekday'] && $r['startTime'] === $v['startTime']))) {
                throw new PDOException('UNIQUE constraint failed: student_lesson');
            }
        }

        $this->tables['studentLesson'][] = $row;

        return 1;
    }

    /** @param Row $v */
    private function applyTrial(array $v): int
    {
        if ($this->find('trialRequest', static fn (array $r): bool => $r['applicantName'] === $v['applicantName'] && $r['applicantPhone'] === $v['applicantPhone']) !== null) {
            return 0;
        }

        $this->tables['trialRequest'][] = [
            'trialRequestId' => $v['trialRequestId'],
            'applicantName' => $v['applicantName'],
            'applicantPhone' => $v['applicantPhone'],
            'applicantNote' => $v['applicantNote'],
            'teacherId' => null,
            'lessonDate' => null,
            'startTime' => null,
        ];

        return 1;
    }

    /** @param Row $v */
    private function deleteFutureBookings(array $v): int
    {
        $slots = [];
        foreach ($this->tables['slot'] as $slot) {
            $slots[$slot['slotId']] = $slot['lessonDate'];
        }

        return $this->delete('booking', static fn (array $r): bool => $r['studentId'] === $v['studentId'] && ($slots[$r['slotId']] ?? '') > $v['after']);
    }

    /** @param callable(Row): bool $match */
    private function deleteSlots(callable $match): int
    {
        $booked = array_map(static fn (array $b): string => $b['slotId'], $this->tables['booking']);

        return $this->delete('slot', static fn (array $r): bool => $match($r) && ! in_array($r['slotId'], $booked, true));
    }

    /** @param Row $v */
    private function applyRecital(array $v): int
    {
        $recital = $this->find('recital', static fn (array $r): bool => $r['recitalId'] === $v['recitalId']);
        $entries = array_filter($this->tables['recitalEntry'], static fn (array $e): bool => $e['recitalId'] === $v['recitalId']);
        $applied = array_filter($entries, static fn (array $e): bool => $e['studentId'] === $v['studentId']);
        if ($recital === null || $applied !== [] || count($entries) >= $recital['capacity']) {
            return 0;
        }

        $this->tables['recitalEntry'][] = ['recitalId' => $v['recitalId'], 'studentId' => $v['studentId'], 'performanceOrder' => null];

        return 1;
    }

    /** @param Row $v */
    private function orderRecital(array $v): int
    {
        $order = $v['performanceOrder'];
        if ($order !== null && $this->find('recitalEntry', static fn (array $e): bool => $e['recitalId'] === $v['recitalId'] && $e['performanceOrder'] === $order && $e['studentId'] !== $v['studentId']) !== null) {
            throw new PDOException('UNIQUE constraint failed: recital_entry.performance_order');
        }

        return $this->update('recitalEntry', static fn (array $e): bool => $e['recitalId'] === $v['recitalId'] && $e['studentId'] === $v['studentId'], ['performanceOrder' => $order]);
    }
}
