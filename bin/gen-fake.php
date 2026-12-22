<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (<table>.jsonl, rows of the database) and one response sample
 * per state (<state>.json, plus empty/<state>.json for the empty screens).
 * Deterministic: mt_srand(42) and a fixed "today" (Tuesday). Values that go false on a write
 * (entryCount, notebookWritten, ...) are derived into the samples and never stored in the tables.
 */

mt_srand(42);

const TODAY = '2026-12-22';
const PER_PAGE = 20;
const WEEKDAYS = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];

$out = dirname(__DIR__) . '/var/fake';
@mkdir($out . '/empty', 0755, true);
array_map('unlink', glob($out . '/empty/*.json') ?: []);

$utc = new DateTimeZone('UTC');
$day = static fn (string $d, int $n = 0): string => (new DateTimeImmutable($d, $utc))->modify("{$n} days")->format('Y-m-d');
$dow = static fn (string $d): int => (int) (new DateTimeImmutable($d, $utc))->format('N');
$minutes = static fn (string $t, int $n): string => date('H:i', strtotime("1970-01-01 {$t}:00 UTC") + $n * 60);
$monday = static fn (string $d): string => (new DateTimeImmutable($d, $utc))->modify('-' . ($dow($d) - 1) . ' days')->format('Y-m-d');
$lastPage = static fn (int $n): int => max(1, (int) ceil($n / PER_PAGE));

// -------- Tables --------
$teachers = [
    ['teacherId' => 'tc-01', 'teacherName' => '佐藤 先生'],
    ['teacherId' => 'tc-02', 'teacherName' => '鈴木 先生'],
    ['teacherId' => 'tc-03', 'teacherName' => '高木 先生'],
];
$teacherName = array_column($teachers, 'teacherName', 'teacherId');

$surnames = ['山田', '田中', '伊藤', '小林', '佐々木', '高橋', '渡辺', '中村', '加藤', '吉田', '山本', '松本', '井上', '木村', '林', '清水', '斎藤', '森', '池田', '橋本', '阿部', '石川', '前田', '藤田', '後藤', '岡田', '村上', '近藤', '石井', '坂本'];
$givens = ['さくら', 'はると', 'こうき', 'まゆ', 'ひな', 'そうた', 'ゆい', 'みお', 'あおい', 'りく', 'ことは', 'ゆうと', 'めい', 'れん', 'いつき', 'みく', 'たいが', 'ほのか', 'かいと', 'ななみ', 'しょうた', 'あかり', 'ゆきな', 'はるか', 'りお', 'だいき', 'あみ', 'けいた', 'つばさ', 'なつき'];
$guardianGivens = ['恵', '健', '美咲', '直樹', '由美', '大輔', '真理', '浩', '智子', '誠', '裕子', '亮', '典子', '学', '陽子'];

$fixed = [
    ['st-01', '山田 さくら', 'g-01', '山田 花子', '090-1111-2222', '2025-04-03'],
    ['st-02', '山田 はると', 'g-01', '山田 花子', '090-1111-2222', '2026-12-20'],
    ['st-03', '田中 こうき', 'g-02', '田中 一郎', '080-3333-4444', '2025-09-11'],
    ['st-04', '伊藤 まゆ', 'g-03', '伊藤 恵', '090-5555-6666', '2024-05-07'],
    ['st-05', '小林 ひな', 'g-04', '小林 健', '090-2000-1005', '2025-06-12'],
    ['st-06', '渡辺 そうた', 'g-05', '渡辺 由美', '090-2000-1006', '2025-10-02'],
    ['st-07', '佐々木 ゆい', 'g-06', '佐々木 大輔', '090-2000-1007', '2026-02-05'],
];
$used = array_column($fixed, 1);
$guardians = [];
$students = [];
foreach ($fixed as [$sid, $name, $gid, $gname, $phone, $enrolled]) {
    $guardians[$gid] = ['guardianId' => $gid, 'guardianName' => $gname, 'guardianPhone' => $phone];
    $students[] = ['studentId' => $sid, 'studentName' => $name, 'guardianId' => $gid, 'enrolledOn' => $enrolled, 'withdrawnOn' => $sid === 'st-04' ? '2026-11-30' : null];
}
for ($i = 8; $i <= 26; $i++) {
    $n = 0;
    do {
        $name = $surnames[($i * 7 + $n) % count($surnames)] . ' ' . $givens[($i * 11 + $n) % count($givens)];
        $n++;
    } while (in_array($name, $used, true));
    $used[] = $name;
    $gid = sprintf('g-%02d', $i - 1);
    $family = explode(' ', $name)[0];
    $guardians[$gid] = ['guardianId' => $gid, 'guardianName' => $family . ' ' . $guardianGivens[$i % count($guardianGivens)], 'guardianPhone' => sprintf('090-%04d-%04d', 2000 + $i * 37, 1000 + $i * 53)];
    $students[] = ['studentId' => sprintf('st-%02d', $i), 'studentName' => $name, 'guardianId' => $gid, 'enrolledOn' => $day('2025-04-01', mt_rand(0, 608)), 'withdrawnOn' => null];
}
$guardians = array_values($guardians);

// Weekly lessons: the fixed ones first, the others from a shuffled pool that avoids the fixed slots.
$taken = ['tc-01|thu|15:00', 'tc-01|tue|16:00', 'tc-02|mon|17:00', 'tc-01|tue|16:30', 'tc-02|tue|16:30'];
$pool = [];
foreach (['tc-01', 'tc-02'] as $tc) {
    foreach ([1, 2, 3, 4, 5, 6] as $wd) {
        for ($m = 15 * 60; $m <= 19 * 60 + 30; $m += 30) {
            $key = sprintf('%s|%s|%02d:%02d', $tc, WEEKDAYS[$wd], intdiv($m, 60), $m % 60);
            if (!in_array($key, $taken, true)) {
                $pool[] = $key;
            }
        }
    }
}
for ($i = count($pool) - 1; $i > 0; $i--) {
    $j = mt_rand(0, $i);
    [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
}
$weeklies = [
    ['studentId' => 'st-01', 'teacherId' => 'tc-01', 'weekday' => 'thu', 'startTime' => '15:00', 'fromDate' => '2025-04-03', 'untilDate' => null],
    ['studentId' => 'st-03', 'teacherId' => 'tc-01', 'weekday' => 'tue', 'startTime' => '16:00', 'fromDate' => '2025-09-11', 'untilDate' => null],
    ['studentId' => 'st-04', 'teacherId' => 'tc-02', 'weekday' => 'mon', 'startTime' => '17:00', 'fromDate' => '2024-05-07', 'untilDate' => '2026-11-30'],
];
foreach ($students as $s) {
    if (in_array($s['studentId'], ['st-01', 'st-02', 'st-03', 'st-04'], true)) {
        continue;
    }
    [$tc, $wd, $st] = explode('|', array_shift($pool));
    $weeklies[] = ['studentId' => $s['studentId'], 'teacherId' => $tc, 'weekday' => $wd, 'startTime' => $st, 'fromDate' => $s['enrolledOn'], 'untilDate' => null];
}
$studentById = array_column($students, null, 'studentId');
$guardianById = array_column($guardians, null, 'guardianId');

$leaves = [
    ['teacherId' => 'tc-01', 'leaveDate' => '2026-12-25'],
    ['teacherId' => 'tc-01', 'leaveDate' => '2027-01-07'],
];
$isLeave = static function (string $tc, string $d) use ($leaves): bool {
    foreach ($leaves as $l) {
        if ($l['teacherId'] === $tc && $l['leaveDate'] === $d) {
            return true;
        }
    }

    return false;
};

// -------- Lessons derived from the tables (never stored) --------
$lessonEnd = static fn (string $start): string => $minutes($start, 30);
$weeklyLesson = static fn (array $w, string $d): array => [
    'lessonId' => "s-{$w['studentId']}-{$d}", 'lessonDate' => $d, 'startTime' => $w['startTime'], 'endTime' => $lessonEnd($w['startTime']),
    'teacherId' => $w['teacherId'], 'studentId' => $w['studentId'], 'lessonKind' => 'regular',
];
$allWeekly = [];
foreach ($weeklies as $w) {
    $last = $w['untilDate'] ?? '2027-02-28';
    for ($d = $w['fromDate']; $d <= $last; $d = $day($d, 1)) {
        if (WEEKDAYS[$dow($d)] === $w['weekday']) {
            $l = $weeklyLesson($w, $d);
            $allWeekly[$l['lessonId']] = $l;
        }
    }
}
$lastLessonBefore = static function (string $sid, string $d) use ($allWeekly): string {
    $ids = array_keys(array_filter($allWeekly, static fn (array $l): bool => $l['studentId'] === $sid && $l['lessonDate'] < $d));

    return end($ids);
};

$st01Origin = $lastLessonBefore('st-01', TODAY);
$st07Origin = $lastLessonBefore('st-07', TODAY);
$absences = [
    ['lessonId' => $st01Origin],
    ['lessonId' => $st07Origin],
    ['lessonId' => 's-st-01-2026-12-24'],
];
$slots = [
    ['slotId' => 'sl-0105', 'teacherId' => 'tc-01', 'lessonDate' => '2026-12-26', 'startTime' => '11:00'],
    ['slotId' => 'sl-0106', 'teacherId' => 'tc-01', 'lessonDate' => '2026-12-26', 'startTime' => '11:30'],
    ['slotId' => 'sl-0107', 'teacherId' => 'tc-02', 'lessonDate' => '2026-12-28', 'startTime' => '17:00'],
    ['slotId' => 'sl-0108', 'teacherId' => 'tc-02', 'lessonDate' => '2027-01-05', 'startTime' => '16:30'],
    ['slotId' => 'sl-0109', 'teacherId' => 'tc-01', 'lessonDate' => '2027-01-05', 'startTime' => '16:30'],
];
$bookings = [
    ['slotId' => 'sl-0106', 'originLessonId' => $st07Origin, 'studentId' => 'st-07'],
    ['slotId' => 'sl-0107', 'originLessonId' => $st01Origin, 'studentId' => 'st-01'],
];
$slotById = array_column($slots, null, 'slotId');

$trialNames = ['高橋 みお', '渡辺 そうた', '中村 あおい', '加藤 りく', '吉田 ことは', '山本 ゆうと', '松本 めい', '井上 れん', '木村 いつき', '林 みく', '清水 たいが', '斎藤 ほのか', '森 かいと', '池田 ななみ', '橋本 しょうた', '阿部 あかり', '石川 ゆきな', '前田 はるか', '藤田 りお', '後藤 だいき', '岡田 あみ', '村上 けいた'];
$trialNotes = ['ピアノ', 'ギターを習いたい', 'ヴァイオリン', '歌を習いたい', 'ドラム', 'ピアノ。初めてです', 'フルート', null];
$trialRequests = [];
foreach ($trialNames as $i => $name) {
    $trialRequests[] = [
        'trialRequestId' => sprintf('tr-%02d', $i + 1), 'applicantName' => $name, 'applicantPhone' => sprintf('080-%04d-%04d', 4000 + $i * 41, 5000 + $i * 29),
        'applicantNote' => $i === 0 ? 'ピアノ' : ($i === 1 ? 'ギターを習いたい' : $trialNotes[$i % count($trialNotes)]),
        'teacherId' => null, 'lessonDate' => null, 'startTime' => null,
    ];
}
$trialRequests[0] = ['teacherId' => 'tc-01', 'lessonDate' => '2026-12-26', 'startTime' => '10:00'] + $trialRequests[0];
$trialRequests[1] = ['teacherId' => 'tc-02', 'lessonDate' => '2026-12-26', 'startTime' => '10:30'] + $trialRequests[1];

// Attendance: every lesson from November to today is recorded present, except a reported absence (no row) and one absence without notice.
$attendanceRecords = [];
foreach ($allWeekly as $l) {
    if ($l['lessonDate'] >= '2026-11-01' && $l['lessonDate'] <= TODAY && !in_array($l['lessonId'], array_column($absences, 'lessonId'), true)) {
        $attendanceRecords[$l['lessonId']] = ['lessonId' => $l['lessonId'], 'attendance' => $l['lessonId'] === 's-st-03-2026-11-10' ? 'absent' : 'present'];
    }
}
$attendanceRecords = array_values($attendanceRecords);

// Notebooks: st-01 and st-03 since July (July–October lessons count as present), the other students of tc-01 only for last week.
$bodies = ['ブルグミュラーの 3 番、右手がなめらかになりました。家では毎日 10 分ゆっくり弾いてください。', '音階の練習を始めました。指の形に気をつけましょう。', '発表会の曲を決めました。来週から楽譜を使います。', 'リズムが安定してきました。メトロノームを使って練習してください。', '新しい曲に入りました。まず左手だけで弾いてみましょう。', '強弱の付け方がよくなりました。この調子で続けましょう。', '楽譜を読むのが速くなりました。初見の練習も続けます。', '今日は姿勢を中心に練習しました。'];
$replies = ['ありがとうございます。毎日続けます。', 'わかりました。家で練習します。', 'ありがとうございます。楽しみにしています。'];
$presentIds = [];
foreach ($attendanceRecords as $r) {
    if ($r['attendance'] === 'present') {
        $presentIds[$r['lessonId']] = true;
    }
}
$notebooks = [];
foreach ($allWeekly as $l) {
    $sid = $l['studentId'];
    $d = $l['lessonDate'];
    $early = in_array($sid, ['st-01', 'st-03'], true) && $d >= '2026-07-01' && $d <= TODAY;
    $recent = $l['teacherId'] === 'tc-01' && $d >= '2026-12-14' && $d <= '2026-12-20';
    $present = isset($presentIds[$l['lessonId']]) || ($early && $d < '2026-11-01' && $l['lessonId'] !== 's-st-03-2026-11-10');
    if ($present && ($early || $recent)) {
        $k = count($notebooks);
        $notebooks[] = [
            'lessonId' => $l['lessonId'], 'notebookBody' => $bodies[$k % count($bodies)],
            'replyBody' => $sid === 'st-01' && $k % 3 === 0 ? $replies[$k % count($replies)] : null,
        ];
    }
}
$notebookIds = array_column($notebooks, null, 'lessonId');

$recitals = [
    ['recitalId' => 'rc-01', 'recitalName' => '春の発表会', 'recitalAt' => '2027-03-21T13:00', 'capacity' => 20],
    ['recitalId' => 'rc-02', 'recitalName' => '夏の発表会', 'recitalAt' => '2027-07-18T13:00', 'capacity' => 20],
];
$recitalEntries = [];
$orders = ['st-03' => 2, 'st-01' => 5, 'st-05' => 1, 'st-06' => 3, 'st-08' => 4];
foreach (['st-01', 'st-03', 'st-05', 'st-06', 'st-08', 'st-09', 'st-10', 'st-11', 'st-12', 'st-13', 'st-14', 'st-15'] as $sid) {
    $recitalEntries[] = ['recitalId' => 'rc-01', 'studentId' => $sid, 'performanceOrder' => $orders[$sid] ?? null];
}

$payments = [];
$monthOf = static fn (string $d): string => substr($d, 0, 7);
foreach ($students as $s) {
    $to = $s['withdrawnOn'] !== null ? $monthOf($s['withdrawnOn']) : '2026-12';
    for ($m = $monthOf($s['enrolledOn']); $m <= $to; $m = (new DateTimeImmutable($m . '-01', $utc))->modify('+1 month')->format('Y-m')) {
        $paidDecember = in_array($s['studentId'], ['st-03', 'st-05', 'st-06'], true);
        if ($m === '2026-12' && !$paidDecember) {
            continue;
        }
        $payments[] = ['studentId' => $s['studentId'], 'paymentMonth' => $m, 'amount' => 8000, 'paidDate' => $m . '-0' . (1 + (int) substr($s['studentId'], 3) % 5)];
    }
}

// -------- Projections (the response samples) --------
$noNulls = static fn (array $a): array => array_filter($a, static fn (mixed $v): bool => $v !== null);
$kids = static fn (string $gid): array => array_map(
    static fn (array $s): array => ['studentId' => $s['studentId'], 'studentName' => $s['studentName']],
    array_values(array_filter($students, static fn (array $s): bool => $s['guardianId'] === $gid)),
);
$absentIds = array_column($absences, 'lessonId');
$statusOf = static fn (array $l): string => in_array($l['lessonId'], $absentIds, true) ? 'absentReported' : ($isLeave($l['teacherId'], $l['lessonDate']) ? 'teacherLeave' : 'scheduled');
$makeupLessons = static function () use ($bookings, $slotById, $lessonEnd): array {
    $r = [];
    foreach ($bookings as $b) {
        $s = $slotById[$b['slotId']];
        $r[] = [
            'lessonId' => 'm-' . $b['slotId'], 'lessonDate' => $s['lessonDate'], 'startTime' => $s['startTime'], 'endTime' => $lessonEnd($s['startTime']),
            'teacherId' => $s['teacherId'], 'studentId' => $b['studentId'], 'lessonKind' => 'makeup',
        ];
    }

    return $r;
};
$guardianSchedule = static function (string $sid) use ($studentById, $kids, $allWeekly, $makeupLessons, $statusOf, $teacherName, $day, $noNulls): array {
    $s = $studentById[$sid];
    $mine = array_filter(array_merge(array_values($allWeekly), $makeupLessons()), static fn (array $l): bool => $l['studentId'] === $sid && $l['lessonDate'] >= TODAY && $l['lessonDate'] <= $day(TODAY, 27));
    usort($mine, static fn (array $a, array $b): int => [$a['lessonDate'], $a['startTime']] <=> [$b['lessonDate'], $b['startTime']]);

    return [
        'students' => $kids($s['guardianId']), 'studentId' => $sid, 'studentName' => $s['studentName'],
        'lessons' => array_map(static function (array $l) use ($statusOf, $teacherName, $day, $noNulls): array {
            $status = $l['lessonKind'] === 'makeup' ? 'scheduled' : $statusOf($l);

            return $noNulls([
                'lessonId' => $l['lessonId'], 'lessonDate' => $l['lessonDate'], 'startTime' => $l['startTime'], 'endTime' => $l['endTime'],
                'teacherName' => $teacherName[$l['teacherId']], 'lessonKind' => $l['lessonKind'], 'lessonStatus' => $status,
                'makeupUntil' => $status === 'scheduled' ? null : $day($l['lessonDate'], 14),
            ]);
        }, array_values($mine)),
    ];
};
$makeupSlots = static function (string $lessonId, bool $allTaken = false) use ($slots, $bookings, $allWeekly, $day, $teacherName, $lessonEnd): array {
    $until = $day($allWeekly[$lessonId]['lessonDate'], 14);
    $booked = array_column($bookings, 'slotId');
    $free = array_filter($slots, static fn (array $s): bool => !$allTaken && !in_array($s['slotId'], $booked, true) && $s['lessonDate'] >= TODAY && $s['lessonDate'] <= $until);
    usort($free, static fn (array $a, array $b): int => [$a['lessonDate'], $a['startTime']] <=> [$b['lessonDate'], $b['startTime']]);

    return ['lessonId' => $lessonId, 'studentId' => $allWeekly[$lessonId]['studentId'], 'slots' => array_map(static fn (array $s): array => [
        'slotId' => $s['slotId'], 'lessonDate' => $s['lessonDate'], 'startTime' => $s['startTime'], 'endTime' => $lessonEnd($s['startTime']),
        'teacherName' => $teacherName[$s['teacherId']],
    ], array_values($free))];
};
$notebookList = static function (string $sid) use ($studentById, $kids, $notebooks, $allWeekly, $teacherName, $lastPage, $noNulls): array {
    $s = $studentById[$sid];
    $mine = array_values(array_filter($notebooks, static fn (array $n): bool => $allWeekly[$n['lessonId']]['studentId'] === $sid));
    usort($mine, static fn (array $a, array $b): int => $allWeekly[$b['lessonId']]['lessonDate'] <=> $allWeekly[$a['lessonId']]['lessonDate']);

    return [
        'students' => $kids($s['guardianId']), 'studentId' => $sid, 'studentName' => $s['studentName'], 'page' => 1, 'lastPage' => $lastPage(count($mine)),
        'notebooks' => array_map(static fn (array $n): array => $noNulls([
            'lessonId' => $n['lessonId'], 'lessonDate' => $allWeekly[$n['lessonId']]['lessonDate'],
            'teacherName' => $teacherName[$allWeekly[$n['lessonId']]['teacherId']], 'notebookBody' => $n['notebookBody'], 'replyBody' => $n['replyBody'],
        ]), array_slice($mine, 0, PER_PAGE)),
    ];
};
$guardianRecitals = static function (string $sid, bool $none = false) use ($studentById, $kids, $recitals, $recitalEntries): array {
    $s = $studentById[$sid];
    $items = [];
    foreach ($none ? [] : $recitals as $r) {
        $entries = array_values(array_filter($recitalEntries, static fn (array $e): bool => $e['recitalId'] === $r['recitalId']));
        $mine = array_values(array_filter($entries, static fn (array $e): bool => $e['studentId'] === $sid));
        $entry = ['studentId' => $sid, 'studentName' => $s['studentName'], 'applied' => $mine !== []];
        if ($mine !== [] && $mine[0]['performanceOrder'] !== null) {
            $entry['performanceOrder'] = $mine[0]['performanceOrder'];
        }
        $items[] = $r + ['entryCount' => count($entries), 'entries' => [$entry]];
    }

    return ['students' => $kids($s['guardianId']), 'studentId' => $sid, 'studentName' => $s['studentName'], 'recitals' => $items];
};
$tuitionRecord = static function (string $sid) use ($studentById, $kids, $payments, $lastPage, $monthOf, $utc): array {
    $s = $studentById[$sid];
    $paid = array_column(array_filter($payments, static fn (array $p): bool => $p['studentId'] === $sid), null, 'paymentMonth');
    $rows = [];
    for ($m = '2026-12'; $m >= $monthOf($s['enrolledOn']); $m = (new DateTimeImmutable($m . '-01', $utc))->modify('-1 month')->format('Y-m')) {
        $rows[] = isset($paid[$m])
            ? ['paymentMonth' => $m, 'paymentState' => 'paid', 'amount' => $paid[$m]['amount'], 'paidDate' => $paid[$m]['paidDate']]
            : ['paymentMonth' => $m, 'paymentState' => 'unpaid'];
    }

    return ['students' => $kids($s['guardianId']), 'studentId' => $sid, 'studentName' => $s['studentName'], 'page' => 1, 'lastPage' => $lastPage(count($rows)), 'payments' => array_slice($rows, 0, PER_PAGE)];
};
$teacherWeek = static function (string $tc, string $week) use ($allWeekly, $makeupLessons, $trialRequests, $statusOf, $studentById, $attendanceRecords, $notebookIds, $slots, $bookings, $leaves, $day, $lessonEnd): array {
    $to = $day($week, 6);
    $attendance = array_column($attendanceRecords, 'attendance', 'lessonId');
    $rows = array_merge(array_values($allWeekly), $makeupLessons());
    foreach ($trialRequests as $t) {
        if ($t['teacherId'] !== null) {
            $rows[] = [
                'lessonId' => 't-' . $t['trialRequestId'], 'lessonDate' => $t['lessonDate'], 'startTime' => $t['startTime'], 'endTime' => $lessonEnd($t['startTime']),
                'teacherId' => $t['teacherId'], 'studentId' => null, 'applicantName' => $t['applicantName'], 'lessonKind' => 'trial',
            ];
        }
    }
    $rows = array_values(array_filter($rows, static fn (array $l): bool => $l['teacherId'] === $tc && $l['lessonDate'] >= $week && $l['lessonDate'] <= $to));
    usort($rows, static fn (array $a, array $b): int => [$a['lessonDate'], $a['startTime']] <=> [$b['lessonDate'], $b['startTime']]);
    $bookedBy = array_column($bookings, 'studentId', 'slotId');
    $mineSlots = array_values(array_filter($slots, static fn (array $s): bool => $s['teacherId'] === $tc && $s['lessonDate'] >= $week && $s['lessonDate'] <= $to));

    return [
        'week' => $week,
        'lessons' => array_map(static function (array $l) use ($statusOf, $studentById, $attendance, $notebookIds): array {
            $r = [
                'lessonId' => $l['lessonId'], 'lessonDate' => $l['lessonDate'], 'startTime' => $l['startTime'], 'endTime' => $l['endTime'],
                $l['lessonKind'] === 'trial' ? 'applicantName' : 'studentName' => $l['lessonKind'] === 'trial' ? $l['applicantName'] : $studentById[$l['studentId']]['studentName'],
                'lessonKind' => $l['lessonKind'], 'lessonStatus' => $l['lessonKind'] === 'regular' ? $statusOf($l) : 'scheduled',
            ];
            if (isset($attendance[$l['lessonId']])) {
                $r['attendance'] = $attendance[$l['lessonId']];
            }
            if ($l['lessonKind'] !== 'trial' && ($attendance[$l['lessonId']] ?? null) === 'present') {
                $r['notebookWritten'] = isset($notebookIds[$l['lessonId']]);
            }

            return $r;
        }, $rows),
        'slots' => array_map(static fn (array $s): array => array_filter([
            'slotId' => $s['slotId'], 'lessonDate' => $s['lessonDate'], 'startTime' => $s['startTime'], 'endTime' => $lessonEnd($s['startTime']),
            'booked' => isset($bookedBy[$s['slotId']]), 'studentName' => isset($bookedBy[$s['slotId']]) ? $studentById[$bookedBy[$s['slotId']]]['studentName'] : null,
        ], static fn (mixed $v): bool => $v !== null), $mineSlots),
        'leaves' => array_values(array_map(
            static fn (array $l): array => ['leaveDate' => $l['leaveDate']],
            array_filter($leaves, static fn (array $l): bool => $l['teacherId'] === $tc && $l['leaveDate'] >= $week && $l['leaveDate'] <= $to),
        )),
    ];
};
$lessonNote = static function (string $lessonId) use ($allWeekly, $studentById, $notebookIds, $noNulls): array {
    $l = $allWeekly[$lessonId];

    return $noNulls([
        'lessonId' => $lessonId, 'studentName' => $studentById[$l['studentId']]['studentName'], 'lessonDate' => $l['lessonDate'],
        'notebookBody' => $notebookIds[$lessonId]['notebookBody'] ?? null, 'replyBody' => $notebookIds[$lessonId]['replyBody'] ?? null,
    ]);
};
$teacherNotebooks = static function (string $tc) use ($notebooks, $allWeekly, $studentById, $lastPage, $noNulls): array {
    $mine = array_values(array_filter($notebooks, static fn (array $n): bool => $allWeekly[$n['lessonId']]['teacherId'] === $tc));
    usort($mine, static fn (array $a, array $b): int => [$allWeekly[$b['lessonId']]['lessonDate'], $b['lessonId']] <=> [$allWeekly[$a['lessonId']]['lessonDate'], $a['lessonId']]);

    return ['page' => 1, 'lastPage' => $lastPage(count($mine)), 'notebooks' => array_map(static fn (array $n): array => $noNulls([
        'lessonId' => $n['lessonId'], 'studentName' => $studentById[$allWeekly[$n['lessonId']]['studentId']]['studentName'], 'lessonDate' => $allWeekly[$n['lessonId']]['lessonDate'],
        'notebookBody' => $n['notebookBody'], 'replyBody' => $n['replyBody'],
    ]), array_slice($mine, 0, PER_PAGE))];
};
$studentList = static function (bool $none = false) use ($students, $guardianById, $weeklies, $teacherName, $lastPage, $noNulls): array {
    $rows = $none ? [] : $students;

    return ['page' => 1, 'lastPage' => $lastPage(count($rows)), 'students' => array_map(static function (array $s) use ($guardianById, $weeklies, $teacherName, $noNulls): array {
        $w = array_values(array_filter($weeklies, static fn (array $w): bool => $w['studentId'] === $s['studentId'] && $w['untilDate'] === null))[0] ?? null;

        return $noNulls([
            'studentId' => $s['studentId'], 'studentName' => $s['studentName'], 'guardianName' => $guardianById[$s['guardianId']]['guardianName'],
            'guardianPhone' => $guardianById[$s['guardianId']]['guardianPhone'], 'teacherName' => $w ? $teacherName[$w['teacherId']] : null,
            'weekday' => $w['weekday'] ?? null, 'startTime' => $w['startTime'] ?? null, 'enrolledOn' => $s['enrolledOn'], 'withdrawnOn' => $s['withdrawnOn'],
        ]);
    }, array_slice($rows, 0, PER_PAGE))];
};
$trialRequestList = static function (bool $none = false) use ($trialRequests, $teacherName, $lastPage, $noNulls): array {
    $rows = $none ? [] : $trialRequests;

    return ['page' => 1, 'lastPage' => $lastPage(count($rows)), 'requests' => array_map(static fn (array $t): array => $noNulls([
        'trialRequestId' => $t['trialRequestId'], 'applicantName' => $t['applicantName'], 'applicantPhone' => $t['applicantPhone'], 'applicantNote' => $t['applicantNote'],
        'assigned' => $t['teacherId'] !== null, 'teacherName' => $t['teacherId'] !== null ? $teacherName[$t['teacherId']] : null, 'lessonDate' => $t['lessonDate'], 'startTime' => $t['startTime'],
    ]), array_slice($rows, 0, PER_PAGE))];
};
$unpaid = static function (string $month) use ($students, $payments, $guardianById, $lastPage, $monthOf): array {
    $paid = array_column(array_filter($payments, static fn (array $p): bool => $p['paymentMonth'] === $month), 'studentId');
    $rows = array_values(array_filter($students, static fn (array $s): bool => $monthOf($s['enrolledOn']) <= $month && ($s['withdrawnOn'] === null || $monthOf($s['withdrawnOn']) >= $month) && !in_array($s['studentId'], $paid, true)));

    return ['month' => $month, 'page' => 1, 'lastPage' => $lastPage(count($rows)), 'students' => array_map(static fn (array $s): array => [
        'studentId' => $s['studentId'], 'studentName' => $s['studentName'], 'guardianName' => $guardianById[$s['guardianId']]['guardianName'], 'guardianPhone' => $guardianById[$s['guardianId']]['guardianPhone'],
    ], array_slice($rows, 0, PER_PAGE))];
};
$officeRecitals = static function (bool $none = false) use ($recitals, $recitalEntries): array {
    return ['recitals' => array_map(static fn (array $r): array => $r + ['entryCount' => count(array_filter($recitalEntries, static fn (array $e): bool => $e['recitalId'] === $r['recitalId']))], $none ? [] : $recitals)];
};
$recitalEntryList = static function (string $rid) use ($recitals, $recitalEntries, $studentById, $noNulls): array {
    $r = array_values(array_filter($recitals, static fn (array $r): bool => $r['recitalId'] === $rid))[0];
    $rows = array_values(array_filter($recitalEntries, static fn (array $e): bool => $e['recitalId'] === $rid));
    usort($rows, static fn (array $a, array $b): int => [$a['performanceOrder'] ?? PHP_INT_MAX, $a['studentId']] <=> [$b['performanceOrder'] ?? PHP_INT_MAX, $b['studentId']]);

    return ['recitalId' => $rid, 'recitalName' => $r['recitalName'], 'entries' => array_map(static fn (array $e): array => $noNulls([
        'studentId' => $e['studentId'], 'studentName' => $studentById[$e['studentId']]['studentName'], 'performanceOrder' => $e['performanceOrder'],
    ]), $rows)];
};

// -------- Write --------
$write = static function (string $name, mixed $data) use ($out): void {
    file_put_contents($out . '/' . $name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
};
$writeTable = static function (string $name, array $rows) use ($out): void {
    $lines = '';
    foreach ($rows as $row) {
        $lines .= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    file_put_contents($out . '/' . $name, $lines);
};
$writeTable('teacher.jsonl', $teachers);
$writeTable('guardian.jsonl', $guardians);
$writeTable('student.jsonl', $students);
$writeTable('studentLesson.jsonl', $weeklies);
$writeTable('teacherLeave.jsonl', $leaves);
$writeTable('slot.jsonl', $slots);
$writeTable('booking.jsonl', $bookings);
$writeTable('absence.jsonl', $absences);
$writeTable('attendanceRecord.jsonl', $attendanceRecords);
$writeTable('notebook.jsonl', $notebooks);
$writeTable('trialRequest.jsonl', $trialRequests);
$writeTable('recital.jsonl', $recitals);
$writeTable('recitalEntry.jsonl', $recitalEntries);
$writeTable('payment.jsonl', $payments);

$write('login.json', new stdClass());
$write('trialForm.json', new stdClass());
$write('trialAccepted.json', ['message' => '体験レッスンの申込を受け付けました。教室から電話でご連絡します。']);
$write('guardianSchedule.json', $guardianSchedule('st-01'));
$write('empty/guardianSchedule.json', $guardianSchedule('st-02'));
$write('makeupSlots.json', $makeupSlots('s-st-01-2026-12-24'));
$write('empty/makeupSlots.json', $makeupSlots('s-st-01-2026-12-24', true));
$write('notebookList.json', $notebookList('st-01'));
$write('empty/notebookList.json', $notebookList('st-02'));
$write('guardianRecitals.json', $guardianRecitals('st-01'));
$write('empty/guardianRecitals.json', $guardianRecitals('st-01', true));
$write('tuitionRecord.json', $tuitionRecord('st-01'));
$write('teacherWeek.json', $teacherWeek('tc-01', $monday(TODAY)));
$write('empty/teacherWeek.json', $teacherWeek('tc-03', $monday(TODAY)));
$write('lessonNote.json', $lessonNote('s-st-03-' . TODAY));
$write('teacherNotebooks.json', $teacherNotebooks('tc-01'));
$write('empty/teacherNotebooks.json', $teacherNotebooks('tc-03'));
$write('studentList.json', $studentList());
$write('empty/studentList.json', $studentList(true));
$write('trialRequests.json', $trialRequestList());
$write('empty/trialRequests.json', $trialRequestList(true));
$write('unpaid.json', $unpaid('2026-12'));
$write('empty/unpaid.json', $unpaid('2026-11'));
$write('officeRecitals.json', $officeRecitals());
$write('empty/officeRecitals.json', $officeRecitals(true));
$write('recitalEntries.json', $recitalEntryList('rc-01'));
$write('empty/recitalEntries.json', $recitalEntryList('rc-02'));

printf("students=%d lessons=%d notebooks=%d payments=%d trialRequests=%d\n", count($students), count($allWeekly), count($notebooks), count($payments), count($trialRequests));
