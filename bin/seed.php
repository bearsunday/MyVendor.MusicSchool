<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.jsonl, the data FakeSqlQuery serves.
 * Every person signs in with the password `music-fake`; the office user is `office`, a teacher's ID is its teacherId.
 *
 * Usage: php bin/seed.php [--shift]
 *   --shift  moves the dates by whole weeks so that the Fake "today" (2026-12-22, a Tuesday) becomes this week's Tuesday.
 *            Without it the dates are those of var/fake, which the tests rely on.
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

const FAKE_TODAY = '2026-12-22';
const PASSWORD = 'music-fake';
const SEEDED_AT = '2026-12-01T00:00:00Z';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$weeks = 0;
$months = 0;
if (in_array('--shift', $argv, true)) {
    $fake = new DateTimeImmutable(FAKE_TODAY);
    $weeks = intdiv((int) $fake->diff(new DateTimeImmutable('today'))->format('%r%a'), 7);
    $moved = $fake->modify(sprintf('%+d weeks', $weeks));
    $months = ((int) $moved->format('Y') - (int) $fake->format('Y')) * 12 + (int) $moved->format('n') - (int) $fake->format('n');
}

$day = static fn (string|null $date): string|null => $date === null || $weeks === 0
    ? $date
    : (new DateTimeImmutable($date))->modify(sprintf('%+d weeks', $weeks))->format('Y-m-d');
$time = static fn (string|null $at): string|null => $at === null || $weeks === 0
    ? $at
    : (new DateTimeImmutable($at))->modify(sprintf('%+d weeks', $weeks))->format('Y-m-d\TH:i');
$month = static fn (string $ym): string => $months === 0
    ? $ym
    : (new DateTimeImmutable($ym . '-01'))->modify(sprintf('%+d months', $months))->format('Y-m');
// s-<studentId>-<date>: the date moves with the lesson
$lessonId = static fn (string $id): string => $weeks === 0 || ! str_starts_with($id, 's-')
    ? $id
    : substr($id, 0, -10) . $day(substr($id, -10));

$load = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file(dirname(__DIR__) . '/var/fake/' . $name . '.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);

$hash = password_hash(PASSWORD, PASSWORD_DEFAULT);
$counts = [];
$insert = static function (string $table, array $rows) use ($conn, &$counts): void {
    foreach ($rows as $row) {
        $conn->insert($table, $row);
    }

    $counts[] = count($rows) . ' ' . $table;
};

$insert('guardians', array_map(static fn (array $r): array => ['id' => $r['guardianId'], 'name' => $r['guardianName'], 'phone' => $r['guardianPhone'], 'password_hash' => $hash], $load('guardian')));
$insert('teachers', array_map(static fn (array $r): array => ['id' => $r['teacherId'], 'name' => $r['teacherName'], 'login_id' => $r['teacherId'], 'password_hash' => $hash], $load('teacher')));
$insert('office_users', [['id' => 'office', 'name' => '事務', 'login_id' => 'office', 'password_hash' => $hash]]);
$insert('students', array_map(static fn (array $r): array => ['id' => $r['studentId'], 'name' => $r['studentName'], 'guardian_id' => $r['guardianId'], 'enrolled_on' => $day($r['enrolledOn']), 'withdrawn_on' => $day($r['withdrawnOn'])], $load('student')));
$insert('student_lessons', array_map(static fn (array $r): array => ['student_id' => $r['studentId'], 'teacher_id' => $r['teacherId'], 'weekday' => $r['weekday'], 'start_time' => $r['startTime'], 'from_date' => $day($r['fromDate']), 'until_date' => $day($r['untilDate'])], $load('studentLesson')));
$insert('teacher_leaves', array_map(static fn (array $r): array => ['teacher_id' => $r['teacherId'], 'leave_date' => $day($r['leaveDate'])], $load('teacherLeave')));
$insert('slots', array_map(static fn (array $r): array => ['id' => $r['slotId'], 'teacher_id' => $r['teacherId'], 'slot_date' => $day($r['lessonDate']), 'start_time' => $r['startTime']], $load('slot')));
$insert('makeup_bookings', array_map(static fn (array $r): array => ['slot_id' => $r['slotId'], 'origin_lesson_id' => $lessonId($r['originLessonId']), 'student_id' => $r['studentId']], $load('booking')));
$insert('lesson_absences', array_map(static fn (array $r): array => ['lesson_id' => $lessonId($r['lessonId']), 'reported_at' => SEEDED_AT], $load('absence')));
$insert('attendances', array_map(static fn (array $r): array => ['lesson_id' => $lessonId($r['lessonId']), 'value' => $r['attendance']], $load('attendanceRecord')));
$insert('notebooks', array_map(static fn (array $r): array => ['lesson_id' => $lessonId($r['lessonId']), 'body' => $r['notebookBody'], 'reply_body' => $r['replyBody']], $load('notebook')));
$trials = $load('trialRequest');
$insert('trial_requests', array_map(static fn (array $r, int $i): array => ['id' => $r['trialRequestId'], 'name' => $r['applicantName'], 'phone' => $r['applicantPhone'], 'note' => $r['applicantNote'], 'teacher_id' => $r['teacherId'], 'trial_date' => $day($r['lessonDate']), 'start_time' => $r['startTime'], 'created_at' => sprintf('2026-12-01T%02d:%02d:00Z', intdiv($i, 60), $i % 60)], $trials, array_keys($trials)));
$insert('recitals', array_map(static fn (array $r): array => ['id' => $r['recitalId'], 'name' => $r['recitalName'], 'held_at' => $time($r['recitalAt']), 'capacity' => $r['capacity']], $load('recital')));
$insert('recital_entries', array_map(static fn (array $r): array => ['recital_id' => $r['recitalId'], 'student_id' => $r['studentId'], 'order_no' => $r['performanceOrder']], $load('recitalEntry')));
$insert('payments', array_map(static fn (array $r): array => ['student_id' => $r['studentId'], 'month' => $month($r['paymentMonth']), 'amount' => $r['amount'], 'paid_date' => $day($r['paidDate'])], $load('payment')));

fwrite(STDOUT, 'Seeded ' . implode(', ', $counts) . ".\n");
