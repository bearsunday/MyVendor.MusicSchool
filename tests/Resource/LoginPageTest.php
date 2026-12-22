<?php

declare(strict_types=1);

namespace Music\School\Resource;

use BEAR\Dev\Http\HttpResource;
use Dom\HTMLDocument;
use Override;
use PHPUnit\Framework\TestCase;

use function dirname;
use function is_dir;
use function mkdir;
use function putenv;

use const Dom\HTML_NO_DEFAULT_NS;
use const LIBXML_NOERROR;

/** The sample login values appear only when MUSIC_DEMO_LOGIN is 1. */
final class LoginPageTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        putenv('MUSIC_DEMO_LOGIN');
    }

    public function testLoginFieldsAreEmptyWithoutDemoLogin(): void
    {
        $httpDir = dirname(__DIR__) . '/Http';
        if (! is_dir($httpDir . '/log')) {
            mkdir($httpDir . '/log', 0777, true);
        }

        $resource = HttpResource::create($httpDir . '/html-index.php', $httpDir . '/log/login-page.log');
        $ro = $resource->get('/login');
        $this->assertSame(200, $ro->code);

        $document = HTMLDocument::createFromString((string) $ro->view, LIBXML_NOERROR | HTML_NO_DEFAULT_NS);
        $fields = $document->querySelectorAll('input[name="loginId"], input[name="password"]');
        $this->assertCount(6, $fields);
        foreach ($fields as $field) {
            $this->assertSame('', $field->getAttribute('value'));
        }
    }
}
