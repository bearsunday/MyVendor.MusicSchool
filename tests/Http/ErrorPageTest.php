<?php

declare(strict_types=1);

namespace Music\School\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use Music\School\Fake\FakeCsrfToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function is_dir;
use function mkdir;

/** Refusals no story row reaches: each page shows the sentence from templates/Error.php and a link back. */
final class ErrorPageTest extends TestCase
{
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error#';

    private static ResourceInterface $resource;

    public static function setUpBeforeClass(): void
    {
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        self::$resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/error-page.log', ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-Token' => FakeCsrfToken::TOKEN]);
    }

    /** @return array<string, array{string, string, array<string, string>, int, string, string}> */
    public static function refusals(): array
    {
        return [
            'empty login id' => ['post', '/login-guardian', ['loginId' => '', 'password' => 'x'], 400, '入力を確認してください', 'href="/login"'],
            'unknown page' => ['get', '/no-such-page', [], 404, 'ページが見つかりません', 'href="/login"'],
            'visitor opens a guardian page' => ['get', '/guardian-schedule', [], 401, 'ログインしてください', 'href="/login"'],
            'visitor opens the teacher week' => ['get', '/teacher-week', [], 401, 'ログインしてください', 'href="/login"'],
            'visitor opens a lesson note' => ['get', '/lesson-note', ['lessonId' => 's-st-03-2026-12-22'], 401, 'ログインしてください', 'href="/login"'],
            'visitor opens the teacher notebooks' => ['get', '/teacher-notebooks', [], 401, 'ログインしてください', 'href="/login"'],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('refusals')]
    public function testRefusalShowsSentenceAndLink(string $method, string $path, array $query, int $code, string $sentence, string $link): void
    {
        $ro = $method === 'post' ? self::$resource->post($path, $query) : self::$resource->get($path, $query);

        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString($sentence, (string) $ro->view);
        $this->assertStringContainsString($link, (string) $ro->view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, (string) $ro->view);
    }
}
