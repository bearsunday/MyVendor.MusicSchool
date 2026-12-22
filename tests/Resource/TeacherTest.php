<?php

declare(strict_types=1);

namespace Music\School\Resource;

use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\ResourceInterface;
use Music\School\Story\ActorModule;
use Music\School\Story\Stories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

class TeacherTest extends TestCase
{
    /** @param array<string, string> $input */
    #[DataProvider('badWrites')]
    public function testWriteWithAnInvalidValueIsRefused(string $method, string $uri, array $input): void
    {
        $this->expectException(JsonSchemaRequestException::class);

        $this->resource(Stories::TEACHER)->{$method}($uri, $input);
    }

    /** @return iterable<string, array{string, string, array<string, string>}> */
    public static function badWrites(): iterable
    {
        yield 'slot after 19:30' => ['put', 'app://self/slot', ['lessonDate' => '2026-12-28', 'startTime' => '20:00']];
        yield 'slot off the half hour' => ['put', 'app://self/slot', ['lessonDate' => '2026-12-28', 'startTime' => '10:15']];
        yield 'slot before 10:00' => ['put', 'app://self/slot', ['lessonDate' => '2026-12-28', 'startTime' => '09:30']];
        yield 'slot date not a date' => ['put', 'app://self/slot', ['lessonDate' => '12月28日', 'startTime' => '10:00']];
        yield 'attendance other than present or absent' => ['put', 'app://self/attendance', ['lessonId' => 's-st-16-2026-12-22', 'attendance' => 'late']];
        yield 'empty notebook' => ['put', 'app://self/notebook', ['lessonId' => 's-st-16-2026-12-22', 'notebookBody' => '']];
        yield 'blank notebook' => ['put', 'app://self/notebook', ['lessonId' => 's-st-16-2026-12-22', 'notebookBody' => '   ']];
        yield 'notebook of 501 characters' => ['put', 'app://self/notebook', ['lessonId' => 's-st-16-2026-12-22', 'notebookBody' => str_repeat('あ', 501)]];
        yield 'leave date not a date' => ['put', 'app://self/teacher-leave', ['leaveDate' => 'あした']];
    }

    /** @param array<string, string> $input */
    #[DataProvider('writes')]
    public function testOnlyATeacherWrites(string $method, string $uri, array $input): void
    {
        $this->assertSame(Code::UNAUTHORIZED, $this->resource(Stories::VISITOR)->{$method}($uri, $input)->code);
        $this->assertSame(Code::FORBIDDEN, $this->resource(Stories::GUARDIAN)->{$method}($uri, $input)->code);
        $this->assertSame(Code::FORBIDDEN, $this->resource(Stories::OFFICE)->{$method}($uri, $input)->code);
    }

    /** @return iterable<string, array{string, string, array<string, string>}> */
    public static function writes(): iterable
    {
        yield 'offer a slot' => ['put', 'app://self/slot', ['lessonDate' => '2026-12-28', 'startTime' => '10:00']];
        yield 'withdraw a slot' => ['delete', 'app://self/slot', ['slotId' => 'sl-0105']];
        yield 'record attendance' => ['put', 'app://self/attendance', ['lessonId' => 's-st-16-2026-12-22', 'attendance' => 'present']];
        yield 'write a notebook' => ['put', 'app://self/notebook', ['lessonId' => 's-st-16-2026-12-22', 'notebookBody' => 'よくできました。']];
        yield 'register a leave' => ['put', 'app://self/teacher-leave', ['leaveDate' => '2026-12-28']];
    }

    private function resource(string $actor): ResourceInterface
    {
        return StoryResource::create('Music\\School', 'fake-hal-api-app', [], new ActorModule($actor));
    }
}
