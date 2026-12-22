<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class TrialForm extends ResourceObject
{
    #[Link(rel: 'doApplyTrial', href: 'app://self/trial-request{?applicantName,applicantPhone,applicantNote}', method: 'put')]
    #[JsonSchema(schema: 'trialForm.json')]
    public function onGet(): static
    {
        $this->body = [];

        return $this;
    }
}
