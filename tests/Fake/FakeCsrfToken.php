<?php

declare(strict_types=1);

namespace Music\School\Fake;

use BEAR\Csrf\CsrfTokenInterface;
use Override;

use function hash_equals;

final readonly class FakeCsrfToken implements CsrfTokenInterface
{
    public const string TOKEN = 'fake-csrf-token';

    #[Override]
    public function issue(): string
    {
        return self::TOKEN;
    }

    #[Override]
    public function verify(string $candidate): bool
    {
        return $candidate !== '' && hash_equals(self::TOKEN, $candidate);
    }

    #[Override]
    public function clear(): void
    {
    }
}
