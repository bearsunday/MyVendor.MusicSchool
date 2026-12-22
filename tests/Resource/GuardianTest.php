<?php

declare(strict_types=1);

namespace Music\School\Resource;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\ResourceInterface;
use DateTimeImmutable;
use Music\School\Injector;
use Music\School\Query\RecitalCommandInterface;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Service\ClockInterface;
use Music\School\Story\ActorModule;
use Music\School\Story\Stories;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;

use function array_column;
use function str_repeat;

class GuardianTest extends TestCase
{
    /** @param array<string, string> $input */
    #[DataProvider('guardianOnly')]
    public function testOnlyAGuardianOpensTheseResources(string $method, string $uri, array $input): void
    {
        $this->assertSame(Code::UNAUTHORIZED, $this->resource(Stories::VISITOR)->{$method}($uri, $input)->code);
        $this->assertSame(Code::FORBIDDEN, $this->resource(Stories::TEACHER)->{$method}($uri, $input)->code);
        $this->assertSame(Code::FORBIDDEN, $this->resource(Stories::OFFICE)->{$method}($uri, $input)->code);
    }

    /** @return iterable<string, array{string, string, array<string, string>}> */
    public static function guardianOnly(): iterable
    {
        yield 'makeup slots' => ['get', 'app://self/makeup-slots', ['lessonId' => 's-st-01-2026-12-24']];
        yield 'book a makeup' => ['post', 'app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-24', 'slotId' => 'sl-0105']];
        yield 'cancel a makeup' => ['delete', 'app://self/makeup-booking', ['lessonId' => 'm-sl-0107']];
        yield 'notebooks' => ['get', 'app://self/notebooks', []];
        yield 'reply to a notebook' => ['put', 'app://self/notebook-reply', ['lessonId' => 's-st-01-2026-12-10', 'replyBody' => 'ありがとうございます。']];
        yield 'recitals' => ['get', 'app://self/guardian-recitals', []];
        yield 'apply to a recital' => ['put', 'app://self/recital-entry', ['recitalId' => 'rc-01', 'studentId' => 'st-01']];
        yield 'tuition' => ['get', 'app://self/tuition', []];
    }

    #[DataProvider('badReplies')]
    public function testReplyNeedsTextWithinTheLimit(string $replyBody): void
    {
        $this->expectException(JsonSchemaRequestException::class);

        $this->resource(Stories::GUARDIAN)->put('app://self/notebook-reply', ['lessonId' => 's-st-01-2026-12-10', 'replyBody' => $replyBody]);
    }

    /** @return iterable<string, array{string}> */
    public static function badReplies(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield '501 characters' => [str_repeat('あ', 501)];
    }

    public function testReplyAcceptsTheLimit(): void
    {
        $ro = $this->resource(Stories::GUARDIAN)->put('app://self/notebook-reply', ['lessonId' => 's-st-01-2026-12-10', 'replyBody' => str_repeat('あ', 500)]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
    }

    public function testReplyReturnsToThePageHoldingTheNotebook(): void
    {
        $ro = $this->resource(Stories::GUARDIAN)->put('app://self/notebook-reply', ['lessonId' => 's-st-01-2026-07-02', 'replyBody' => 'ありがとうございます。']);

        $this->assertSame('/notebooks?studentId=st-01&page=2', $ro->headers['Location']);
    }

    public function testASlotAlreadyBookedCannotBeTakenAgain(): void
    {
        $injector = $this->injector(Stories::GUARDIAN);
        $resource = $injector->getInstance(ResourceInterface::class);
        $first = $resource->post('app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-24', 'slotId' => 'sl-0105']);
        $resource->put('app://self/lesson-absence', ['lessonId' => 's-st-01-2026-12-31']);
        $second = $resource->post('app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-31', 'slotId' => 'sl-0105']);

        $this->assertSame(Code::CREATED, $first->code);
        $this->assertSame(409, $second->code);
        $this->assertSame('その枠はもう埋まりました', $second->body['message']);
    }

    public function testBookingAnUnreportedLessonIsRefused(): void
    {
        $ro = $this->resource(Stories::GUARDIAN)->post('app://self/makeup-bookings', ['lessonId' => 's-st-01-2026-12-31', 'slotId' => 'sl-0105']);

        $this->assertSame(409, $ro->code);
    }

    public function testBookingForAnotherFamilyIsRefused(): void
    {
        $ro = $this->resource(Stories::GUARDIAN)->post('app://self/makeup-bookings', ['lessonId' => 's-st-03-2026-11-10', 'slotId' => 'sl-0105']);

        $this->assertSame(Code::FORBIDDEN, $ro->code);
    }

    public function testAbsenceIsAcceptedUntilTheLessonStarts(): void
    {
        $before = $this->resource(Stories::OTHER_GUARDIAN, '2026-12-22T15:59:00+09:00')->put('app://self/lesson-absence', ['lessonId' => 's-st-03-2026-12-22']);
        $atStart = $this->resource(Stories::OTHER_GUARDIAN, '2026-12-22T16:00:00+09:00')->put('app://self/lesson-absence', ['lessonId' => 's-st-03-2026-12-22']);

        $this->assertSame(Code::SEE_OTHER, $before->code);
        $this->assertSame(409, $atStart->code);
    }

    public function testAMakeupCanBeCancelledUntilItStarts(): void
    {
        $before = $this->resource(Stories::GUARDIAN, '2026-12-28T16:59:00+09:00')->delete('app://self/makeup-booking', ['lessonId' => 'm-sl-0107']);
        $atStart = $this->resource(Stories::GUARDIAN, '2026-12-28T17:00:00+09:00')->delete('app://self/makeup-booking', ['lessonId' => 'm-sl-0107']);

        $this->assertSame(Code::SEE_OTHER, $before->code);
        $this->assertSame(409, $atStart->code);
        $this->assertSame('始まった振替は取り消せません', $atStart->body['message']);
    }

    public function testStartedSlotsAreNotOffered(): void
    {
        $morning = $this->slotIds('2026-12-26T10:59:00+09:00');
        $atStart = $this->slotIds('2026-12-26T11:00:00+09:00');

        $this->assertContains('sl-0105', $morning);
        $this->assertNotContains('sl-0105', $atStart);
    }

    public function testASlotOnTheFourteenthDayIsOfferedAndTheNextDayIsNot(): void
    {
        $injector = $this->injector(Stories::GUARDIAN);
        $command = $injector->getInstance(ScheduleCommandInterface::class);
        $command->addSlot('sl-0201', 'tc-02', '2027-01-07', '10:00');
        $command->addSlot('sl-0202', 'tc-02', '2027-01-08', '10:00');

        $ro = $injector->getInstance(ResourceInterface::class)->get('app://self/makeup-slots', ['lessonId' => 's-st-01-2026-12-24']);
        $ids = array_column($ro->body['slots'], 'slotId');

        $this->assertContains('sl-0201', $ids);
        $this->assertNotContains('sl-0202', $ids);
    }

    public function testTheSlotsOfAMakeupLessonKeepTheChildOfTheLesson(): void
    {
        $injector = $this->injector(Stories::GUARDIAN);
        $injector->getInstance(ScheduleCommandInterface::class)->addLeave('tc-02', '2026-12-28');

        $ro = $injector->getInstance(ResourceInterface::class)->get('app://self/makeup-slots', ['lessonId' => 'm-sl-0107']);

        $this->assertSame(200, $ro->code);
        $this->assertSame('st-01', $ro->body['studentId']);
    }

    public function testAFullRecitalRefusesTheNextChildButKeepsTheAppliedOne(): void
    {
        $injector = $this->injector(Stories::GUARDIAN);
        $injector->getInstance(RecitalCommandInterface::class)->open('rc-03', '秋の発表会', '2027-10-10T13:00', 1);
        $resource = $injector->getInstance(ResourceInterface::class);

        $first = $resource->put('app://self/recital-entry', ['recitalId' => 'rc-03', 'studentId' => 'st-01']);
        $again = $resource->put('app://self/recital-entry', ['recitalId' => 'rc-03', 'studentId' => 'st-01']);
        $full = $resource->put('app://self/recital-entry', ['recitalId' => 'rc-03', 'studentId' => 'st-02']);

        $this->assertSame(Code::SEE_OTHER, $first->code);
        $this->assertSame(Code::SEE_OTHER, $again->code);
        $this->assertSame(409, $full->code);
        $this->assertSame('定員に達しました', $full->body['message']);
    }

    public function testAPastRecitalIsHiddenAndRefusesEntries(): void
    {
        $sameDay = $this->resource(Stories::GUARDIAN, '2027-03-21T18:00:00+09:00')->get('app://self/guardian-recitals');
        $nextDay = $this->resource(Stories::GUARDIAN, '2027-03-22T09:00:00+09:00');
        $listed = $nextDay->get('app://self/guardian-recitals');
        $entry = $nextDay->put('app://self/recital-entry', ['recitalId' => 'rc-01', 'studentId' => 'st-02']);

        $this->assertSame(['rc-01', 'rc-02'], array_column($sameDay->body['recitals'], 'recitalId'));
        $this->assertSame(['rc-02'], array_column($listed->body['recitals'], 'recitalId'));
        $this->assertSame(409, $entry->code);
    }

    public function testAWithdrawnChildHasNoScheduleAndTuitionEndsAtTheLastMonth(): void
    {
        $resource = $this->resource('g-03');

        $schedule = $resource->get('app://self/guardian-schedule');
        $tuition = $resource->get('app://self/tuition');

        $this->assertSame([], $schedule->body['lessons']);
        $this->assertSame('2026-11', $tuition->body['payments'][0]['paymentMonth']);
        $this->assertSame(2, $tuition->body['lastPage']);
    }

    public function testNotebookPagesAreRoundedIntoRange(): void
    {
        $resource = $this->resource(Stories::GUARDIAN);

        $this->assertSame(1, $resource->get('app://self/notebooks', ['studentId' => 'st-01', 'page' => 0])->body['page']);
        $this->assertSame(1, $resource->get('app://self/tuition', ['studentId' => 'st-01', 'page' => -3])->body['page']);
    }

    public function testAChildWithoutLessonsHasEmptyNotebooksAndSchedule(): void
    {
        $resource = $this->resource(Stories::GUARDIAN);

        $this->assertSame([], $resource->get('app://self/notebooks', ['studentId' => 'st-02'])->body['notebooks']);
        $this->assertSame([], $resource->get('app://self/guardian-schedule', ['studentId' => 'st-02'])->body['lessons']);
    }

    /** @return list<string> */
    private function slotIds(string $now): array
    {
        $ro = $this->resource(Stories::GUARDIAN, $now)->get('app://self/makeup-slots', ['lessonId' => 's-st-01-2026-12-24']);

        return array_column($ro->body['slots'], 'slotId');
    }

    private function resource(string $actor, string|null $now = null): ResourceInterface
    {
        return $this->injector($actor, $now)->getInstance(ResourceInterface::class);
    }

    private function injector(string $actor, string|null $now = null): InjectorInterface
    {
        $module = new class ($actor, $now) extends AbstractModule {
            public function __construct(
                private readonly string $actor,
                private readonly string|null $now,
            ) {
                parent::__construct();
            }

            #[Override]
            protected function configure(): void
            {
                $this->install(new ActorModule($this->actor));
                if ($this->now === null) {
                    return;
                }

                $this->bind(ClockInterface::class)->toInstance(new class ($this->now) implements ClockInterface {
                    public function __construct(
                        private readonly string $now,
                    ) {
                    }

                    #[Override]
                    public function now(): DateTimeImmutable
                    {
                        return new DateTimeImmutable($this->now);
                    }
                });
            }
        };

        return Injector::getOverrideInstance('fake-hal-api-app', $module);
    }
}
