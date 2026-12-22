<?php

declare(strict_types=1);

namespace Music\School\Resource;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\ResourceInterface;
use Music\School\Fake\FakeSqlQuery;
use Music\School\Injector;
use Music\School\Query\ScheduleQueryInterface;
use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Auth\TeacherUser;
use Music\School\Service\Auth\Visitor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\InjectorInterface;

use function count;
use function json_encode;
use function str_repeat;
use function strpos;

class VisitorTest extends TestCase
{
    private ResourceInterface $resource;
    private AuthSessionInterface $session;
    private ScheduleQueryInterface $schedule;

    protected function setUp(): void
    {
        $injector = $this->injector();
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->session = $injector->getInstance(AuthSessionInterface::class);
        $this->schedule = $injector->getInstance(ScheduleQueryInterface::class);
        $this->session->logout();
    }

    public function testGuardianSignsInAsTheGuardianOfThePhone(): void
    {
        $ro = $this->resource->post('app://self/login-guardian', ['loginId' => '090-1111-2222', 'password' => FakeSqlQuery::PASSWORD]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame('/guardian-schedule', $ro->headers['Location']);
        $this->assertEquals(new GuardianUser('g-01', '山田 花子'), $this->session->currentUser());
    }

    public function testTeacherSignsInAsTheTeacher(): void
    {
        $ro = $this->resource->post('app://self/login-teacher', ['loginId' => 'tc-02', 'password' => FakeSqlQuery::PASSWORD]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame('/teacher-week', $ro->headers['Location']);
        $this->assertEquals(new TeacherUser('tc-02', '鈴木 先生'), $this->session->currentUser());
    }

    public function testOfficeSignsInAsTheOffice(): void
    {
        $ro = $this->resource->post('app://self/login-office', ['loginId' => 'office', 'password' => FakeSqlQuery::PASSWORD]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame('/students', $ro->headers['Location']);
        $this->assertEquals(new OfficeUser('事務'), $this->session->currentUser());
    }

    public function testFailedLoginLeavesTheVisitorSignedOutAndRevealsNothing(): void
    {
        $wrong = $this->resource->post('app://self/login-guardian', ['loginId' => '090-1111-2222', 'password' => 'wrong']);
        $unknown = $this->resource->post('app://self/login-guardian', ['loginId' => '000-0000-0000', 'password' => FakeSqlQuery::PASSWORD]);

        $this->assertSame(Code::UNAUTHORIZED, $wrong->code);
        $this->assertSame($wrong->body, $unknown->body);
        $this->assertEquals(new Visitor(), $this->session->currentUser());
    }

    public function testLoginAnswersCarryNeitherThePasswordNorItsHash(): void
    {
        $ok = $this->resource->post('app://self/login-guardian', ['loginId' => '090-1111-2222', 'password' => FakeSqlQuery::PASSWORD]);
        $ng = $this->resource->post('app://self/login-guardian', ['loginId' => '090-1111-2222', 'password' => 'wrong']);

        foreach ([$ok, $ng] as $ro) {
            $text = (string) json_encode([$ro->body, $ro->headers]);
            $this->assertFalse(strpos($text, FakeSqlQuery::PASSWORD));
            $this->assertFalse(strpos($text, '$2y$'));
            $this->assertFalse(strpos($text, 'passwordHash'));
        }
    }

    public function testLogoutTwiceGivesTheSameAnswer(): void
    {
        $this->resource->post('app://self/login-office', ['loginId' => 'office', 'password' => FakeSqlQuery::PASSWORD]);

        $first = $this->resource->post('app://self/logout');
        $second = $this->resource->post('app://self/logout');

        $this->assertSame(Code::SEE_OTHER, $first->code);
        $this->assertSame($first->code, $second->code);
        $this->assertSame($first->headers['Location'], $second->headers['Location']);
        $this->assertEquals(new Visitor(), $this->session->currentUser());
    }

    public function testTheSameApplicantAppliesOnlyOnce(): void
    {
        $before = count($this->schedule->trials());
        $apply = ['applicantName' => '小林 はるか', 'applicantPhone' => '090-7777-8888', 'applicantNote' => 'ピアノ'];

        $first = $this->resource->put('app://self/trial-request', $apply);
        $second = $this->resource->put('app://self/trial-request', $apply);

        $this->assertSame($first->code, $second->code);
        $this->assertSame($first->headers['Location'], $second->headers['Location']);
        $this->assertCount($before + 1, $this->schedule->trials());
    }

    public function testAnApplicantOfTheSchoolsRecordsStaysOne(): void
    {
        $before = count($this->schedule->trials());

        $ro = $this->resource->put('app://self/trial-request', ['applicantName' => '高橋 みお', 'applicantPhone' => '080-4000-5000']);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertCount($before, $this->schedule->trials());
    }

    /** @param array<string, string> $input */
    #[DataProvider('badTrials')]
    public function testTrialNeedsANameAndAPhoneWithinTheLimits(array $input): void
    {
        $this->expectException(JsonSchemaRequestException::class);

        $this->resource->put('app://self/trial-request', $input);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function badTrials(): iterable
    {
        $ok = ['applicantName' => '小林 はるか', 'applicantPhone' => '090-7777-8888'];

        yield 'empty name' => [['applicantName' => ''] + $ok];
        yield 'blank name' => [['applicantName' => '   '] + $ok];
        yield 'name of 21 characters' => [['applicantName' => str_repeat('あ', 21)] + $ok];
        yield 'empty phone' => [['applicantPhone' => ''] + $ok];
        yield 'phone with letters' => [['applicantPhone' => '090-abcd'] + $ok];
        yield 'phone of 21 characters' => [['applicantPhone' => str_repeat('1', 21)] + $ok];
        yield 'note of 101 characters' => [['applicantNote' => str_repeat('あ', 101)] + $ok];
    }

    public function testTrialAcceptsTheLimits(): void
    {
        $ro = $this->resource->put('app://self/trial-request', [
            'applicantName' => str_repeat('あ', 20),
            'applicantPhone' => str_repeat('1', 20),
            'applicantNote' => str_repeat('あ', 100),
        ]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
    }

    private function injector(): InjectorInterface
    {
        return Injector::getInstance('fake-hal-api-app');
    }
}
