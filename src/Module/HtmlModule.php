<?php

declare(strict_types=1);

namespace Music\School\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorHandler;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use Music\School\Provide\Error\EmbedUnwrappingErrorHandler;
use Music\School\Provide\Representation\MusicHelpers;
use Music\School\Service\Auth\Home;
use Override;
use Qiq\Helpers;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
        $this->bind(QiqErrorHandler::class);
        $this->bind(ErrorInterface::class)->to(EmbedUnwrappingErrorHandler::class);
        $this->bind(Home::class);
        $this->bind(Helpers::class)->to(MusicHelpers::class);
    }
}
