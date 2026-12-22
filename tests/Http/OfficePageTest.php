<?php

declare(strict_types=1);

namespace Music\School\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use Music\School\Fake\FakeCsrfToken;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function is_dir;
use function mkdir;

/**
 * The refusals of the office pages: the sentence of stories.md and the list to go back to.
 *
 * @SuppressWarnings("PHPMD.StaticAccess")
 */
final class OfficePageTest extends TestCase
{
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error#';

    private static ResourceInterface $resource;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        self::$resource = HttpResource::create(
            __DIR__ . '/html-index.php',
            $logDir . '/office-page.log',
            ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-Token' => FakeCsrfToken::TOKEN, 'X-Test-Actor' => 'office'],
        );
    }

    /** @return array<string, array{string, string, array<string, string>, int, string, string}> */
    public static function refusals(): array
    {
        return [
            'unknown recital' => ['get', '/recital-entries', ['recitalId' => 'rc-99'], 404, 'その発表会は見つかりません', 'href="/recitals"'],
            'unknown teacher' => ['post', '/student-lesson', ['studentId' => 'st-02', 'teacherId' => 'tc-99', 'weekday' => 'wed', 'startTime' => '10:00'], 404, 'その講師は見つかりません', 'href="/students"'],
            'unknown trial request' => ['post', '/trial-assignment', ['trialRequestId' => 'tr-99', 'teacherId' => 'tc-03', 'lessonDate' => '2026-12-24', 'startTime' => '10:00'], 404, 'その申込は見つかりません', 'href="/trial-requests"'],
            'payment after today' => ['post', '/payments', ['studentId' => 'st-01', 'paymentMonth' => '2026-12', 'amount' => '8000', 'paidDate' => '2026-12-23'], 409, '入金日は今日までです', 'href="/unpaid"'],
            'recital tomorrow or later only' => ['post', '/recitals', ['recitalName' => '冬の発表会', 'recitalAt' => '2026-12-22T22:00', 'capacity' => '10'], 409, '発表会の日付は、明日以降を選んでください', 'href="/recitals"'],
            'empty student name' => ['post', '/students', ['studentName' => '', 'guardianName' => '青木 一郎', 'guardianPhone' => '090-7777-8888'], 400, '入力を確認してください', 'href="/students"'],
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
