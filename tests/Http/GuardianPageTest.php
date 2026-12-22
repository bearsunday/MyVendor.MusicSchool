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

/** Refusals of the guardian and visitor pages that only the HTML shows: the sentence of the rule and a way back. */
final class GuardianPageTest extends TestCase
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

        self::$resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/guardian-page.log', ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-Token' => FakeCsrfToken::TOKEN, 'X-Test-Actor' => 'g-01']);
    }

    /** @return array<string, array{string, array<string, string>, int, string, string}> */
    public static function refusals(): array
    {
        return [
            'booking a slot someone else took' => ['/makeup-bookings', ['lessonId' => 's-st-01-2026-12-24', 'slotId' => 'sl-0106'], 409, 'その枠はもう埋まりました', 'href="/makeup-slots?lessonId=s-st-01-2026-12-24"'],
            'booking a slot that does not exist' => ['/makeup-bookings', ['lessonId' => 's-st-01-2026-12-24', 'slotId' => 'sl-9999'], 404, 'その枠は見つかりません', 'href="/makeup-slots?lessonId=s-st-01-2026-12-24"'],
            'cancelling a lesson of another family' => ['/makeup-booking', ['lessonId' => 's-st-03-2026-12-29'], 403, 'この操作はできません', 'href="/guardian-schedule"'],
            'cancelling a weekly lesson' => ['/makeup-booking', ['lessonId' => 's-st-01-2026-12-31'], 409, '振替のレッスンではありません', 'href="/guardian-schedule"'],
            'replying to a notebook not written yet' => ['/notebook-reply', ['lessonId' => 's-st-01-2026-12-31', 'replyBody' => 'こんにちは'], 404, 'その連絡帳はまだ書かれていません', 'href="/guardian-schedule"'],
            'applying for a recital that does not exist' => ['/recital-entry', ['recitalId' => 'rc-99', 'studentId' => 'st-01'], 404, 'その発表会は見つかりません', 'href="/guardian-schedule"'],
            'applying for a child of another family' => ['/recital-entry', ['recitalId' => 'rc-01', 'studentId' => 'st-03'], 403, 'この操作はできません', 'href="/guardian-schedule"'],
            'trial without a name' => ['/trial-request', ['applicantName' => '', 'applicantPhone' => '090-7777-8888'], 400, '入力を確認してください', 'href="/'],
        ];
    }

    /** @param array<string, string> $form */
    #[DataProvider('refusals')]
    public function testRefusalShowsSentenceAndLink(string $path, array $form, int $code, string $sentence, string $link): void
    {
        $ro = self::$resource->post($path, $form);

        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString($sentence, (string) $ro->view);
        $this->assertStringContainsString($link, (string) $ro->view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, (string) $ro->view);
    }

    public function testOtherFamilyPagesRefuseWithSentence(): void
    {
        $ro = self::$resource->get('/notebooks', ['studentId' => 'st-03']);

        $this->assertSame(403, $ro->code);
        $this->assertStringContainsString('この操作はできません', (string) $ro->view);
    }
}
