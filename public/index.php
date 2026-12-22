<?php

declare(strict_types=1);

use Music\School\Bootstrap;

require dirname(__DIR__) . '/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: 'html-app', $GLOBALS, $_SERVER));
