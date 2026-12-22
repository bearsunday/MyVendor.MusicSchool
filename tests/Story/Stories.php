<?php

declare(strict_types=1);

namespace Music\School\Story;

use Music\School\Story\Group\GuardianStories;
use Music\School\Story\Group\OfficeStories;
use Music\School\Story\Group\TeacherStories;
use Music\School\Story\Group\VisitorStories;

use function array_merge;
use function str_starts_with;

/**
 * Ids are those of var/fake. The clock stands at 2026-12-22 21:00 (Tuesday).
 *
 * @psalm-type Story = array{
 *     uri: string,
 *     code: int,
 *     path: string,
 *     body: array<string, mixed>,
 *     files?: array<string, string>,
 *     description?: string,
 *     flow?: string|list<string>,
 *     notes?: array<string, string>
 * }
 */
final class Stories
{
    public const string VISITOR = 'visitor';
    public const string OFFICE = 'office';
    public const string GUARDIAN = 'g-01';
    public const string OTHER_GUARDIAN = 'g-02';
    public const string TEACHER = 'tc-01';
    public const string OTHER_TEACHER = 'tc-02';

    /** Who signs in for a row: the first words of its title, otherwise nobody. */
    public static function actor(string $title): string
    {
        return match (true) {
            str_starts_with($title, '別の保護者') => self::OTHER_GUARDIAN,
            str_starts_with($title, '保護者') => self::GUARDIAN,
            str_starts_with($title, '別の講師') => self::OTHER_TEACHER,
            str_starts_with($title, '講師') => self::TEACHER,
            str_starts_with($title, '事務') => self::OFFICE,
            default => self::VISITOR,
        };
    }

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return array_merge(
            GuardianStories::followable(),
            TeacherStories::followable(),
            OfficeStories::followable(),
            VisitorStories::followable(),
        );
    }

    /** @return array<string, Story> */
    public static function apiOnly(): array
    {
        return array_merge(
            GuardianStories::apiOnly(),
            TeacherStories::apiOnly(),
            OfficeStories::apiOnly(),
            VisitorStories::apiOnly(),
        );
    }
}
