<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

use BEAR\Csrf\CsrfTokenInterface;
use Override;
use RuntimeException;

use function is_array;
use function is_string;
use function session_destroy;
use function session_name;
use function session_regenerate_id;
use function session_start;
use function session_status;

use const PHP_SESSION_ACTIVE;

/** @SuppressWarnings("PHPMD.Superglobals") Session adapter boundary. */
final class NativeAuthSession implements AuthSessionInterface
{
    private const string KEY = 'music_user';

    public function __construct(
        private readonly CsrfTokenInterface $csrf,
    ) {
    }

    #[Override]
    public function currentUser(): UserInterface
    {
        if (session_status() !== PHP_SESSION_ACTIVE && ! isset($_COOKIE[session_name()])) {
            return new Visitor();
        }

        $this->start();
        $saved = $_SESSION[self::KEY] ?? null;
        if (! is_array($saved) || ! is_string($saved['name'] ?? null)) {
            return new Visitor();
        }

        return match ($saved['role'] ?? null) {
            'guardian' => is_string($saved['id'] ?? null) ? new GuardianUser($saved['id'], $saved['name']) : new Visitor(),
            'teacher' => is_string($saved['id'] ?? null) ? new TeacherUser($saved['id'], $saved['name']) : new Visitor(),
            'office' => new OfficeUser($saved['name']),
            default => new Visitor(),
        };
    }

    #[Override]
    public function login(UserInterface $user): void
    {
        $this->start();
        if (! session_regenerate_id(true)) {
            throw new RuntimeException('The session id could not be rotated');
        }

        $this->csrf->clear();
        $_SESSION[self::KEY] = match (true) {
            $user instanceof GuardianUser => ['role' => 'guardian', 'id' => $user->guardianId, 'name' => $user->guardianName],
            $user instanceof TeacherUser => ['role' => 'teacher', 'id' => $user->teacherId, 'name' => $user->teacherName],
            $user instanceof OfficeUser => ['role' => 'office', 'id' => '', 'name' => $user->officeName],
            default => throw new RuntimeException('A visitor cannot sign in'),
        };
    }

    #[Override]
    public function logout(): void
    {
        $this->start();
        $this->csrf->clear();
        $_SESSION = [];
        session_destroy();
    }

    private function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_start();
    }
}
