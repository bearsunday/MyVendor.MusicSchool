<?php

declare(strict_types=1);

use Music\School\Bootstrap;
use Music\School\Http\HtmlEntryModule;
use Music\School\Injector;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// A notice or warning while rendering would otherwise end up in the page body with the expected status code.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$dbDir = dirname(__DIR__, 2) . '/var/db';
$persisted = is_file($dbDir . '/html.sqlite3');
if ($persisted) {
    putenv('MUSIC_DB_DSN=sqlite:' . $dbDir . '/html.sqlite3');
}

$actor = $_SERVER['HTTP_X_TEST_ACTOR'] ?? null;
$injector = Injector::getOverrideInstance($persisted ? 'html-app' : 'fake-html-app', new HtmlEntryModule($actor));
exit((new Bootstrap())->run($injector, $GLOBALS, $_SERVER));
