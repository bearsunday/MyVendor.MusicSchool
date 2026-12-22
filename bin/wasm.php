<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data,
 * and every request moves its dates to this week.
 */

use Music\School\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

// Demos on the same origin share /persist, so every name here carries the app's name.
$database = '/persist/music.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';
// The CSRF token and the sign-in live in the session. php-cgi-wasm starts PHP again after a non-zero exit or a
// service worker restart, which empties /tmp.
$sessions = '/persist/music-sessions';

const FAKE_TODAY = '2026-12-22';
const TIMEZONE = 'Asia/Tokyo';
// The sample dates only move forward from FAKE_TODAY; a first pass this far ahead keeps unique keys apart while rows move.
const DETOUR_WEEKS = 5200;
const DETOUR_MONTHS = 1200;

/**
 * Whole weeks from FAKE_TODAY to today (MUSIC_DEMO_TODAY stands in for it in wasm/smoke.mjs), and the months the sample payments move with them.
 *
 * @return array{int, int}
 */
$offsets = static function (): array {
    $fake = new DateTimeImmutable(FAKE_TODAY, new DateTimeZone(TIMEZONE));
    $today = new DateTimeImmutable($_SERVER['MUSIC_DEMO_TODAY'] ?? 'today', new DateTimeZone(TIMEZONE));
    $weeks = intdiv((int) $fake->diff($today)->format('%r%a'), 7);
    $moved = $fake->modify(sprintf('%+d weeks', $weeks));
    $months = ((int) $moved->format('Y') - (int) $fake->format('Y')) * 12 + (int) $moved->format('n') - (int) $fake->format('n');

    return [$weeks, $months];
};

/** Moves every date column of the sample data; PRAGMA user_version keeps how many weeks the database has moved. */
$shift = static function (string $path, int $weeks, int $months): void {
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $applied = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($applied === $weeks) {
        return;
    }

    $appliedMonths = $applied === 0 ? 0 : (static function (int $applied): int {
        $fake = new DateTimeImmutable(FAKE_TODAY);
        $moved = $fake->modify(sprintf('%+d weeks', $applied));

        return ((int) $moved->format('Y') - (int) $fake->format('Y')) * 12 + (int) $moved->format('n') - (int) $fake->format('n');
    })($applied);
    $move = static function (int $deltaWeeks, int $deltaMonths) use ($pdo): void {
        $days = sprintf("'%+d days'", $deltaWeeks * 7);
        $months = sprintf("'%+d months'", $deltaMonths);
        foreach (
            [
                'students' => ['enrolled_on', 'withdrawn_on'],
                'student_lessons' => ['from_date', 'until_date'],
                'teacher_leaves' => ['leave_date'],
                'slots' => ['slot_date'],
                'trial_requests' => ['trial_date'],
                'payments' => ['paid_date'],
            ] as $table => $columns
        ) {
            $sets = implode(', ', array_map(static fn (string $c): string => sprintf('%1$s = date(%1$s, %2$s)', $c, $days), $columns));
            $pdo->exec(sprintf('UPDATE %s SET %s', $table, $sets));
        }

        $pdo->exec(sprintf("UPDATE recitals SET held_at = strftime('%%Y-%%m-%%dT%%H:%%M', held_at, %s)", $days));
        $pdo->exec(sprintf("UPDATE payments SET month = strftime('%%Y-%%m', month || '-01', %s)", $months));
        // s-<studentId>-<date>: the date moves with the lesson; m-... ids do not.
        $lessonId = sprintf('substr(%%1$s, 1, length(%%1$s) - 10) || date(substr(%%1$s, -10), %s)', $days);
        foreach (['makeup_bookings' => 'origin_lesson_id', 'lesson_absences' => 'lesson_id', 'attendances' => 'lesson_id', 'notebooks' => 'lesson_id'] as $table => $column) {
            $pdo->exec(sprintf("UPDATE %s SET %s = %s WHERE %s LIKE 's-%%'", $table, $column, sprintf($lessonId, $column), $column));
        }
    };

    $pdo->exec('BEGIN');
    $move(DETOUR_WEEKS, DETOUR_MONTHS);
    $move($weeks - $applied - DETOUR_WEEKS, $months - $appliedMonths - DETOUR_MONTHS);
    $pdo->exec('PRAGMA user_version = ' . $weeks);
    $pdo->exec('COMMIT');
};

[$weeks, $months] = $offsets();

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    header('Content-Type: text/plain; charset=UTF-8');
    if (! copy($seed, $database)) {
        http_response_code(500);
        echo "デモのデータを戻せませんでした\n";
        exit(0);
    }

    $shift($database, $weeks, $months);
    $kept = array_filter(glob($sessions . '/*') ?: [], static fn (string $session): bool => ! unlink($session));
    if ($kept !== []) {
        http_response_code(500);
        echo "デモのデータは戻しましたが、セッションを消しきれませんでした\n";
        exit(0);
    }

    echo "デモのデータを初めの状態に戻しました\n";
    exit(0);
}

if (! is_file($database)) {
    copy($seed, $database);
}

$shift($database, $weeks, $months);

if (! is_dir($sessions)) {
    mkdir($sessions);
}

ini_set('session.save_path', $sessions);
// The sign-in forms show the sample IDs and password.
putenv('MUSIC_DEMO_LOGIN=1');

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
