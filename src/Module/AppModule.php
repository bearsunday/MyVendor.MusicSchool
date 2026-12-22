<?php

declare(strict_types=1);

namespace Music\School\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use Music\School\Provider\CurrentUserProvider;
use Music\School\Service\Auth\Actor;
use Music\School\Service\Auth\AuthSessionInterface;
use Music\School\Service\Auth\NativeAuthSession;
use Music\School\Service\Auth\SignIn;
use Music\School\Service\Auth\UserInterface;
use Music\School\Service\ClockInterface;
use Music\School\Service\Dates;
use Music\School\Service\GuardianNotebooks;
use Music\School\Service\GuardianStudents;
use Music\School\Service\IdGeneratorInterface;
use Music\School\Service\LessonCalendar;
use Music\School\Service\MakeupPolicy;
use Music\School\Service\PageAnswer;
use Music\School\Service\PageSlicer;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;
use Music\School\Service\SystemClock;
use Music\School\Service\TeacherLessons;
use Music\School\Service\UlidGenerator;
use Override;
use Ray\AuraSqlModule\AuraSqlModule;
use Ray\Di\Scope;
use Ray\MediaQuery\MediaQuerySqlModule;

use function getenv;
use function is_string;

final class AppModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $appDir = $this->appMeta->appDir;
        $this->install(new PackageModule());
        $this->install(new RoleModule());
        $env = getenv('MUSIC_DB_DSN');
        $dsn = is_string($env) && $env !== '' ? $env : "sqlite:{$appDir}/var/db/music.sqlite3";
        $this->install(new AuraSqlModule($dsn, (string) getenv('MUSIC_DB_USER'), (string) getenv('MUSIC_DB_PASSWORD')));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        $allowedOrigin = (string) getenv('MUSIC_ALLOWED_ORIGIN');
        $this->install($allowedOrigin === '' ? CsrfModule::withoutSameOriginCheck() : CsrfModule::withSameOriginCheck($allowedOrigin));
        $this->bind(ClockInterface::class)->to(SystemClock::class);
        $this->bind(IdGeneratorInterface::class)->to(UlidGenerator::class);
        $this->bind(AuthSessionInterface::class)->to(NativeAuthSession::class)->in(Scope::SINGLETON);
        $this->bind(UserInterface::class)->toProvider(CurrentUserProvider::class);
        foreach ([Actor::class, SignIn::class, Dates::class, GuardianStudents::class, LessonCalendar::class, Responder::class, TeacherLessons::class, PageSlicer::class, StudentRoster::class, MakeupPolicy::class, GuardianNotebooks::class, PageAnswer::class] as $service) {
            $this->bind($service);
        }
    }
}
