<?php

declare(strict_types=1);

namespace Music\School\Service\Auth;

use Music\School\Types;

/**
 * Where each kind of person starts and what they can open from every screen.
 *
 * @psalm-import-type HomeLink from Types
 */
final readonly class Home
{
    private const array LOGIN = ['class' => 'goLogin', 'href' => '/login', 'label' => 'ログイン'];
    private const array GUARDIAN = [
        ['class' => 'goGuardianSchedule', 'href' => '/guardian-schedule', 'label' => '子どもの予定'],
        ['class' => 'goNotebookList', 'href' => '/notebooks', 'label' => '連絡帳'],
        ['class' => 'goGuardianRecitals', 'href' => '/guardian-recitals', 'label' => '発表会'],
        ['class' => 'goTuitionRecord', 'href' => '/tuition', 'label' => '月謝の記録'],
    ];
    private const array TEACHER = [
        ['class' => 'goTeacherWeek', 'href' => '/teacher-week', 'label' => '週のレッスン表'],
        ['class' => 'goTeacherNotebooks', 'href' => '/teacher-notebooks', 'label' => '連絡帳と返事'],
    ];
    private const array OFFICE = [
        ['class' => 'goStudentList', 'href' => '/students', 'label' => '生徒'],
        ['class' => 'goTrialRequests', 'href' => '/trial-requests', 'label' => '体験の申込'],
        ['class' => 'goUnpaid', 'href' => '/unpaid', 'label' => '未払いの生徒'],
        ['class' => 'goOfficeRecitals', 'href' => '/recitals', 'label' => '発表会の管理'],
    ];

    public function __construct(
        private UserInterface $user,
    ) {
    }

    public function signedIn(): bool
    {
        return ! $this->user instanceof Visitor;
    }

    /** @return HomeLink The first screen of the signed-in person, or the login */
    public function first(): array
    {
        return $this->menu()[0] ?? self::LOGIN;
    }

    /** @return list<HomeLink> */
    public function menu(): array
    {
        return match (true) {
            $this->user instanceof GuardianUser => self::GUARDIAN,
            $this->user instanceof TeacherUser => self::TEACHER,
            $this->user instanceof OfficeUser => self::OFFICE,
            default => [],
        };
    }
}
