<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class TrialAccepted extends ResourceObject
{
    #[Link(rel: 'goTrialForm', href: 'app://self/trial-form')]
    #[JsonSchema(schema: 'trialAccepted.json')]
    public function onGet(): static
    {
        $this->body = ['message' => '体験レッスンの申込を受け付けました。教室から電話で日時をお知らせします。'];

        return $this;
    }
}
