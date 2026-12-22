<?php

declare(strict_types=1);

namespace Music\School\Story;

use Music\School\Service\Auth\GuardianUser;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Auth\TeacherUser;
use Music\School\Service\Auth\UserInterface;
use Override;
use Ray\Di\AbstractModule;
use RuntimeException;

use function dirname;
use function file;
use function json_decode;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/** Signs in as a person of var/fake: a guardian, a teacher, the office, or no one. */
final class ActorModule extends AbstractModule
{
    public function __construct(
        private readonly string $actor,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        if ($this->actor === Stories::VISITOR) {
            return;
        }

        $this->bind(UserInterface::class)->toInstance($this->user());
    }

    private function user(): UserInterface
    {
        return match (true) {
            $this->actor === Stories::OFFICE => new OfficeUser('事務'),
            $this->actor[0] === 'g' => $this->guardian(),
            $this->actor[0] === 't' => $this->teacher(),
            default => throw new RuntimeException("Unknown actor {$this->actor}"),
        };
    }

    private function guardian(): GuardianUser
    {
        $row = $this->row('guardian', 'guardianId');

        return new GuardianUser($row['guardianId'], $row['guardianName']);
    }

    private function teacher(): TeacherUser
    {
        $row = $this->row('teacher', 'teacherId');

        return new TeacherUser($row['teacherId'], $row['teacherName']);
    }

    /** @return array<string, string> */
    private function row(string $table, string $key): array
    {
        $lines = file(dirname(__DIR__, 2) . '/var/fake/' . $table . '.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            /** @var array<string, string> $row */
            $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            if ($row[$key] === $this->actor) {
                return $row;
            }
        }

        throw new RuntimeException("No {$this->actor} in var/fake/{$table}.jsonl");
    }
}
