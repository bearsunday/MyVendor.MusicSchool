<?php

declare(strict_types=1);

use Music\School\Bootstrap;
use Music\School\Http\ClockModule;
use Music\School\Injector;
use Music\School\Story\ActorModule;
use Music\School\Story\Stories;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

putenv('MUSIC_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/http.sqlite3');
$module = new ClockModule();
$actor = $_SERVER['HTTP_X_TEST_ACTOR'] ?? Stories::VISITOR;
$module->override(new ActorModule($actor));
exit((new Bootstrap())->run(Injector::getOverrideInstance('hal-api-app', $module), $GLOBALS, $_SERVER));
