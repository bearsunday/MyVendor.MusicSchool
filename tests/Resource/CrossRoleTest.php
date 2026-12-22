<?php

declare(strict_types=1);

namespace Music\School\Resource;

use Aura\Sql\ExtendedPdo;
use BEAR\Resource\ResourceInterface;
use Music\School\Fake\ClockAtModule;
use Music\School\Fake\FakeClock;
use Music\School\Injector;
use Music\School\Story\ActorModule;
use Music\School\Story\PersistedModule;
use Music\School\Story\Stories;
use Override;
use PHPUnit\Framework\TestCase;

use function array_column;
use function copy;
use function dirname;
use function is_file;

/**
 * What one person does and another person then sees, on the SQL of var/db/sql.
 *
 * A row of tests/Story has one actor. Needs var/db/test.sqlite3 (`composer sqlite:test`).
 */
final class CrossRoleTest extends TestCase
{
    private ExtendedPdo $pdo;

    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/cross-role.sqlite3');
        $this->pdo = new ExtendedPdo('sqlite:' . $dbDir . '/cross-role.sqlite3');
    }

    public function testAWithdrawnStudentCannotBookAMakeupOrApplyForARecital(): void
    {
        $this->as(Stories::OFFICE)->put('app://self/student-withdrawal', ['studentId' => 'st-01']);
        $guardian = $this->as(Stories::GUARDIAN);

        $slots = $guardian->get('app://self/makeup-slots', ['lessonId' => 's-st-01-2026-12-17']);
        $booking = $guardian->post('app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-17', 'slotId' => 'sl-0105']);
        $entry = $guardian->put('app://self/recital-entry', ['recitalId' => 'rc-02', 'studentId' => 'st-01']);

        $this->assertSame([409, '退会した生徒は、振替を予約できません'], [$slots->code, $slots->body['message']]);
        $this->assertSame(409, $booking->code);
        $this->assertSame([409, '退会した生徒は、発表会に申し込めません'], [$entry->code, $entry->body['message']]);
        $recitals = $guardian->get('app://self/guardian-recitals', ['studentId' => 'st-01'])->body['recitals'];
        $this->assertSame(['rc-01'], array_column($recitals, 'recitalId'), 'Only the recital applied for before leaving');
    }

    public function testTheLessonOfTheWithdrawalDayIsNeitherShownNorReportedAbsent(): void
    {
        $morning = '2026-12-31T09:00:00+09:00';
        $this->as(Stories::OFFICE, $morning)->put('app://self/student-withdrawal', ['studentId' => 'st-01']);
        $guardian = $this->as(Stories::GUARDIAN, $morning);

        $absence = $guardian->put('app://self/lesson-absence', ['lessonId' => 's-st-01-2026-12-31']);

        $this->assertSame([409, '退会した生徒は、休みの連絡ができません'], [$absence->code, $absence->body['message']]);
        $this->assertSame([], $guardian->get('app://self/guardian-schedule', ['studentId' => 'st-01'])->body['lessons']);
    }

    public function testAChildWhoLeftComesLast(): void
    {
        $this->as(Stories::OFFICE)->put('app://self/student-withdrawal', ['studentId' => 'st-01']);

        $schedule = $this->as(Stories::GUARDIAN)->get('app://self/guardian-schedule')->body;

        $this->assertSame('st-02', $schedule['studentId']);
        $this->assertSame(['st-02', 'st-01'], array_column($schedule['students'], 'studentId'));
    }

    public function testABookedSlotOfALeaveDayDoesNotOpenAgain(): void
    {
        $this->as(Stories::TEACHER)->put('app://self/teacher-leave', ['leaveDate' => '2026-12-26']);
        $this->as(Stories::OFFICE)->put('app://self/student-withdrawal', ['studentId' => 'st-07']);
        $guardian = $this->as(Stories::GUARDIAN);

        $slots = $guardian->get('app://self/makeup-slots', ['lessonId' => 's-st-01-2026-12-24'])->body['slots'];
        $booking = $guardian->post('app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-24', 'slotId' => 'sl-0106']);
        $week = $this->as(Stories::TEACHER)->get('app://self/teacher-week', ['week' => '2026-12-21'])->body;

        $this->assertSame(['sl-0109', 'sl-0108'], array_column($slots, 'slotId'));
        $this->assertSame(404, $booking->code);
        $this->assertSame([], $week['slots']);
    }

    public function testRecitalEntriesAreListedInTheOrderOfApplication(): void
    {
        $this->pdo->perform("INSERT INTO recital_entries (recital_id, student_id, order_no) VALUES ('rc-02', 'st-12', NULL)");
        $this->as(Stories::OTHER_GUARDIAN)->put('app://self/recital-entry', ['recitalId' => 'rc-02', 'studentId' => 'st-03']);

        $entries = $this->as(Stories::OFFICE)->get('app://self/recital-entries', ['recitalId' => 'rc-02'])->body['entries'];

        $this->assertSame(['st-12', 'st-03'], array_column($entries, 'studentId'));
    }

    public function testAMissedLessonOffersNoSlotsOnceItsMakeupIsBooked(): void
    {
        $guardian = $this->as(Stories::GUARDIAN);
        $until = static fn (): array => array_column($guardian->get('app://self/guardian-schedule')->body['lessons'], 'makeupUntil', 'lessonId');
        $this->assertSame('2027-01-07', $until()['s-st-01-2026-12-24']);

        $guardian->post('app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-24', 'slotId' => 'sl-0105']);

        $this->assertArrayNotHasKey('s-st-01-2026-12-24', $until());
    }

    public function testALessonIdWithoutACalendarDayIsNotFound(): void
    {
        $guardian = $this->as(Stories::GUARDIAN);

        $this->assertSame(404, $guardian->get('app://self/makeup-slots', ['lessonId' => 's-foo'])->code);
        $this->assertSame(404, $guardian->get('app://self/makeup-slots', ['lessonId' => 's-st-01-2026-99-99'])->code);
        $this->assertSame(404, $guardian->put('app://self/lesson-absence', ['lessonId' => 's-st-01-2026-99-99'])->code);
    }

    private function as(string $actor, string $now = FakeClock::NOW): ResourceInterface
    {
        $module = new PersistedModule($this->pdo);
        $module->override(new ActorModule($actor));
        $module->override(new ClockAtModule($now));

        return Injector::getOverrideInstance('hal-api-app', $module)->getInstance(ResourceInterface::class);
    }
}
