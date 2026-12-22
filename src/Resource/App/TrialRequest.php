<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Query\ScheduleCommandInterface;
use Music\School\Service\Dates;
use Music\School\Service\IdGeneratorInterface;
use Music\School\Service\Responder;

#[NoHttpCache]
class TrialRequest extends ResourceObject
{
    public function __construct(
        private readonly ScheduleCommandInterface $schedule,
        private readonly IdGeneratorInterface $ids,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[JsonSchema(params: 'doApplyTrial.json')]
    public function onPut(string $applicantName, string $applicantPhone, string|null $applicantNote = null): static
    {
        $this->schedule->applyTrial($this->ids->next('tr'), $applicantName, $applicantPhone, $applicantNote, $this->dates->timestamp());

        return $this->responder->seeOther($this, '/trial-accepted');
    }
}
