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
    private const array LOGIN = ['class' => 'goLogin', 'href' => '/login', 'label' => 'ログインの画面を開く'];
    private const array GUARDIAN = [
        ['class' => 'goGuardianSchedule', 'href' => '/guardian-schedule', 'label' => '子どもの予定を見る'],
        ['class' => 'goNotebookList', 'href' => '/notebooks', 'label' => '連絡帳を読む'],
        ['class' => 'goGuardianRecitals', 'href' => '/guardian-recitals', 'label' => '発表会を見る'],
        ['class' => 'goTuitionRecord', 'href' => '/tuition', 'label' => '月謝の記録を見る'],
    ];
    private const array TEACHER = [
        ['class' => 'goTeacherWeek', 'href' => '/teacher-week', 'label' => '週のレッスン表を見る'],
        ['class' => 'goTeacherNotebooks', 'href' => '/teacher-notebooks', 'label' => '連絡帳と返事を読む'],
    ];
    private const array OFFICE = [
        ['class' => 'goStudentList', 'href' => '/students', 'label' => '生徒の一覧を見る'],
        ['class' => 'goTrialRequests', 'href' => '/trial-requests', 'label' => '体験の申込を見る'],
        ['class' => 'goUnpaid', 'href' => '/unpaid', 'label' => '未払いの生徒を見る'],
        ['class' => 'goOfficeRecitals', 'href' => '/recitals', 'label' => '発表会の一覧を見る'],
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
