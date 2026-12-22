<?php

declare(strict_types=1);

namespace Music\School\Resource;

use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\ResourceInterface;
use Music\School\Injector;
use Music\School\Query\PeopleCommandInterface;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Query\RecitalCommandInterface;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Story\ActorModule;
use Music\School\Story\Stories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\MediaQuery\Result\AffectedRows;

use function array_column;
use function array_filter;
use function in_array;
use function password_verify;
use function str_repeat;

class OfficeTest extends TestCase
{
    private ResourceInterface $resource;
    private PeopleQueryInterface $people;
    private ScheduleQueryInterface $schedule;
    private RecitalCommandInterface $recitalCommand;

    protected function setUp(): void
    {
        $injector = Injector::getOverrideInstance('fake-hal-api-app', new ActorModule(Stories::OFFICE));
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->people = $injector->getInstance(PeopleQueryInterface::class);
        $this->schedule = $injector->getInstance(ScheduleQueryInterface::class);
        $this->recitalCommand = $injector->getInstance(RecitalCommandInterface::class);
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('badWrites')]
    public function testWriteWithAnInvalidValueIsRefused(string $method, string $uri, array $input): void
    {
        $this->expectException(JsonSchemaRequestException::class);

        $this->resource->{$method}($uri, $input);
    }

    /** @return iterable<string, array{string, string, array<string, mixed>}> */
    public static function badWrites(): iterable
    {
        $student = ['studentName' => '青木 はな', 'guardianName' => '青木 一郎', 'guardianPhone' => '090-7777-8888', 'password' => 'pass-word-1'];
        $lesson = ['studentId' => 'st-02', 'teacherId' => 'tc-03', 'weekday' => 'wed', 'startTime' => '10:00'];
        $payment = ['studentId' => 'st-01', 'paymentMonth' => '2026-12', 'amount' => 8000, 'paidDate' => '2026-12-22'];
        $recital = ['recitalName' => '秋の発表会', 'recitalAt' => '2027-10-10T13:00', 'capacity' => 15];

        yield 'student name of 21 characters' => ['post', 'app://self/students', ['studentName' => str_repeat('あ', 21)] + $student];
        yield 'student name blank' => ['post', 'app://self/students', ['studentName' => '  '] + $student];
        yield 'guardian name of 21 characters' => ['post', 'app://self/students', ['guardianName' => str_repeat('あ', 21)] + $student];
        yield 'phone with letters' => ['post', 'app://self/students', ['guardianPhone' => '090-abcd'] + $student];
        yield 'password of 7 characters' => ['post', 'app://self/students', ['password' => '1234567'] + $student];
        yield 'weekday not a weekday' => ['post', 'app://self/student-lesson', ['weekday' => 'sun'] + $lesson];
        yield 'lesson time off the half hour' => ['post', 'app://self/student-lesson', ['startTime' => '10:15'] + $lesson];
        yield 'lesson time after 19:30' => ['post', 'app://self/student-lesson', ['startTime' => '20:00'] + $lesson];
        yield 'payment of 0 yen' => ['post', 'app://self/payments', ['amount' => 0] + $payment];
        yield 'payment of 100001 yen' => ['post', 'app://self/payments', ['amount' => 100001] + $payment];
        yield 'payment month not a month' => ['post', 'app://self/payments', ['paymentMonth' => '12月'] + $payment];
        yield 'recital of capacity 0' => ['post', 'app://self/recitals', ['capacity' => 0] + $recital];
        yield 'recital of capacity 31' => ['post', 'app://self/recitals', ['capacity' => 31] + $recital];
        yield 'recital name of 51 characters' => ['post', 'app://self/recitals', ['recitalName' => str_repeat('あ', 51)] + $recital];
        yield 'recital date not a date' => ['post', 'app://self/recitals', ['recitalAt' => '10月10日'] + $recital];
        yield 'order of 0' => ['put', 'app://self/recital-order', ['recitalId' => 'rc-01', 'performanceOrder' => ['st-09' => 0]]];
        yield 'order of a word' => ['put', 'app://self/recital-order', ['recitalId' => 'rc-01', 'performanceOrder' => ['st-09' => 'x']]];
    }

    public function testAmountBoundariesAreAccepted(): void
    {
        foreach ([1, 100000] as $i => $amount) {
            $ro = $this->resource->post('app://self/payments', ['studentId' => 'st-0' . (1 + $i * 1), 'paymentMonth' => '2026-12', 'amount' => $amount, 'paidDate' => '2026-12-22']);

            $this->assertSame(201, $ro->code);
        }
    }

    public function testOnlyTheOfficeWrites(): void
    {
        $writes = [
            ['post', 'app://self/students', ['studentName' => '青木 はな', 'guardianName' => '青木 一郎', 'guardianPhone' => '090-7777-8888', 'password' => 'pass-word-1']],
            ['post', 'app://self/student-lesson', ['studentId' => 'st-02', 'teacherId' => 'tc-03', 'weekday' => 'wed', 'startTime' => '10:00']],
            ['put', 'app://self/student-withdrawal', ['studentId' => 'st-03']],
            ['put', 'app://self/trial-assignment', ['trialRequestId' => 'tr-03', 'teacherId' => 'tc-03', 'lessonDate' => '2026-12-24', 'startTime' => '10:00']],
            ['post', 'app://self/payments', ['studentId' => 'st-01', 'paymentMonth' => '2026-12', 'amount' => 8000, 'paidDate' => '2026-12-22']],
            ['post', 'app://self/recitals', ['recitalName' => '秋の発表会', 'recitalAt' => '2027-10-10T13:00', 'capacity' => 15]],
            ['put', 'app://self/recital-order', ['recitalId' => 'rc-01', 'performanceOrder' => ['st-09' => 6]]],
        ];
        foreach ([Stories::VISITOR => 401, Stories::GUARDIAN => 403, Stories::TEACHER => 403] as $actor => $code) {
            $resource = StoryResource::create('Music\\School', 'fake-hal-api-app', [], new ActorModule($actor));
            foreach ($writes as [$method, $uri, $input]) {
                $this->assertSame($code, $resource->{$method}($uri, $input)->code, $actor . ' ' . $uri);
            }
        }
    }

    public function testThePasswordIsStoredAsAHash(): void
    {
        $spy = new class implements PeopleCommandInterface {
            public string $hash = '';

            public function addGuardian(string $guardianId, string $guardianName, string $guardianPhone, string $passwordHash): AffectedRows
            {
                $this->hash = $passwordHash;

                return new AffectedRows(1);
            }

            public function addStudent(string $studentId, string $studentName, string $guardianId, string $enrolledOn): AffectedRows
            {
                return new AffectedRows(1);
            }

            public function assignLesson(string $studentId, string $teacherId, string $weekday, string $startTime, string $fromDate): AffectedRows
            {
                return new AffectedRows(1);
            }

            public function stopLesson(string $studentId, string $untilDate): AffectedRows
            {
                return new AffectedRows(1);
            }

            public function withdrawStudent(string $studentId, string $withdrawnOn): AffectedRows
            {
                return new AffectedRows(1);
            }
        };
        $module = new class (new ActorModule(Stories::OFFICE), $spy) extends AbstractModule {
            public function __construct(AbstractModule $actor, private readonly PeopleCommandInterface $spy)
            {
                parent::__construct($actor);
            }

            protected function configure(): void
            {
                $this->bind(PeopleCommandInterface::class)->toInstance($this->spy);
            }
        };
        $resource = Injector::getOverrideInstance('fake-hal-api-app', $module)->getInstance(ResourceInterface::class);

        $resource->post('app://self/students', ['studentName' => '青木 はな', 'guardianName' => '青木 一郎', 'guardianPhone' => '090-7777-8888', 'password' => 'pass-word-1']);

        $this->assertNotSame('pass-word-1', $spy->hash);
        $this->assertTrue(password_verify('pass-word-1', $spy->hash));
    }

    public function testTheFirstLessonStartsTomorrow(): void
    {
        $this->resource->post('app://self/student-lesson', ['studentId' => 'st-02', 'teacherId' => 'tc-03', 'weekday' => 'tue', 'startTime' => '10:00']);

        $lessons = array_filter($this->people->regularLessons(), static fn (array $lesson): bool => $lesson['studentId'] === 'st-02');

        $this->assertSame(['2026-12-23'], array_column($lessons, 'fromDate'));
    }

    public function testWithdrawalRemovesTheFutureMakeupAndKeepsTheSlotAvailable(): void
    {
        $booked = static fn (array $rows): array => array_column(array_filter($rows, static fn (array $row): bool => $row['studentId'] === 'st-01'), 'slotId');
        $before = $booked($this->schedule->bookings());
        $this->assertNotSame([], $before);

        $this->resource->put('app://self/student-withdrawal', ['studentId' => 'st-01']);

        $this->assertSame([], $booked($this->schedule->bookings()));
        $slotIds = array_column($this->schedule->slots(), 'slotId');
        foreach ($before as $slotId) {
            $this->assertTrue(in_array($slotId, $slotIds, true));
        }

        $this->assertNotSame([], $this->schedule->attendances());
    }

    public function testANewApplicationIsUndecided(): void
    {
        $this->recitalCommand->apply('rc-01', 'st-02');

        $entries = $this->resource->get('app://self/recital-entries', ['recitalId' => 'rc-01'])->body['entries'];
        $last = $entries[12];

        $this->assertSame('st-02', $last['studentId']);
        $this->assertArrayNotHasKey('performanceOrder', $last);
    }
}
