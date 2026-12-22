<?php

declare(strict_types=1);

namespace Music\School\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

use function array_map;
use function copy;
use function dirname;
use function is_file;

/**
 * Follows every followable row over the HTML pages: `<a>` with GET, `<form>` with POST.
 *
 * tests/Http/html-index.php serves var/db/html.sqlite3 when it exists (a copy of the seeded test database) and var/fake otherwise.
 */
final class HtmlStoryTest extends AbstractStoryTest
{
    private string $actor = Stories::VISITOR;

    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            return;
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/html.sqlite3');
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $headers = ['Sec-Fetch-Site' => 'same-origin'];
        if ($this->actor !== Stories::VISITOR) {
            $headers['X-Test-Actor'] = $this->actor;
        }

        return HttpResource::create(dirname(__DIR__) . '/Http/html-index.php', $this->storyLog(dirname(__DIR__) . '/Http/log/html'), $headers);
    }

    /** @return array<string, array{string, int, string, array<string, mixed>}> */
    public static function pageRows(): array
    {
        return array_map(static fn (array $row): array => [$row['uri'], $row['code'], $row['path'], $row['files'] ?? []], Stories::followable());
    }

    /** @param array<string, string> $files */
    #[DataProvider('pageRows')]
    public function testStory(string $uri, int $code, string $path, array $files = []): void
    {
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, files: $files);
    }
}
