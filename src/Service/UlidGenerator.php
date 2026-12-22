<?php

declare(strict_types=1);

namespace Music\School\Service;

use DateTimeImmutable;
use Override;

use function intdiv;
use function random_int;
use function strtolower;

/** `<prefix>-<ULID>`: sortable by issue time, so the order of registration is kept. */
final class UlidGenerator implements IdGeneratorInterface
{
    private const string ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
    private const int TIME_LENGTH = 10;
    private const int RANDOM_LENGTH = 16;

    #[Override]
    public function next(string $prefix): string
    {
        $millis = (int) (new DateTimeImmutable())->format('Uv');
        $time = '';
        for ($i = 0; $i < self::TIME_LENGTH; $i++) {
            $time = self::ALPHABET[$millis & 31] . $time;
            $millis = intdiv($millis, 32);
        }

        $random = '';
        for ($i = 0; $i < self::RANDOM_LENGTH; $i++) {
            $random .= self::ALPHABET[random_int(0, 31)];
        }

        return strtolower($prefix) . '-' . $time . $random;
    }
}
