<?php

declare(strict_types=1);

namespace Music\School\Story\Group;

use Music\School\Fake\FakeSqlQuery;
use Music\School\Story\Stories;

use function http_build_query;

/** @psalm-import-type Story from Stories */
final class VisitorStories
{
    private const string FAILED = 'IDかパスワードが違います';

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            'ログインする保護者は電話番号とパスワードで子どもの予定に入れる' => [
                'uri' => 'app://self/login#link=self:doLoginGuardian?' . self::credentials('090-1111-2222'),
                'code' => 200,
                'path' => '/guardian-schedule',
                'body' => ['studentId' => 'st-01'],
                'description' => '保護者が、電話番号とパスワードでログインして、最初の子どもの予定を開く。',
                'flow' => 'flow-guardian-see-schedule',
            ],
            'ログインする講師は ID とパスワードで週のレッスン表に入れる' => [
                'uri' => 'app://self/login#link=self:doLoginTeacher?' . self::credentials('tc-01'),
                'code' => 200,
                'path' => '/teacher-week',
                'body' => [],
                'description' => '講師が、ID とパスワードでログインして、今週のレッスン表を開く。',
                'flow' => 'flow-teacher-see-week',
            ],
            'ログインする事務は ID とパスワードで生徒の一覧に入れる' => [
                'uri' => 'app://self/login#link=self:doLoginOffice?' . self::credentials('office'),
                'code' => 200,
                'path' => '/students',
                'body' => [],
                'description' => '事務が、ID とパスワードでログインして、生徒の一覧を開く。',
                'flow' => 'flow-office-register-student',
            ],
            'ログインする保護者は間違ったパスワードでは入れない' => [
                'uri' => 'app://self/login#link=self:doLoginGuardian?' . self::credentials('090-1111-2222', 'wrong'),
                'code' => 401,
                'path' => '/login-guardian',
                'body' => ['message' => self::FAILED],
                'description' => 'パスワードが違う保護者は、ログインできず理由を 1 文で伝えられる。',
                'flow' => 'flow-guardian-see-schedule',
            ],
            'ログインする保護者は知らない ID でも間違ったパスワードと同じ文で断られる' => [
                'uri' => 'app://self/login#link=self:doLoginGuardian?' . self::credentials('000-0000-0000'),
                'code' => 401,
                'path' => '/login-guardian',
                'body' => ['message' => self::FAILED],
                'description' => '登録のない ID でも、パスワードの間違いと同じ文で断られ、ID があるかどうかは分からない。',
                'flow' => 'flow-guardian-see-schedule',
            ],
            'ログインする講師は間違ったパスワードでは入れない' => [
                'uri' => 'app://self/login#link=self:doLoginTeacher?' . self::credentials('tc-01', 'wrong'),
                'code' => 401,
                'path' => '/login-teacher',
                'body' => ['message' => self::FAILED],
                'description' => 'パスワードが違う講師は、ログインできず理由を 1 文で伝えられる。',
                'flow' => 'flow-teacher-see-week',
            ],
            'ログインする講師は知らない ID でも同じ文で断られる' => [
                'uri' => 'app://self/login#link=self:doLoginTeacher?' . self::credentials('tc-99'),
                'code' => 401,
                'path' => '/login-teacher',
                'body' => ['message' => self::FAILED],
                'description' => '登録のない講師の ID は、パスワードの間違いと同じ文で断られる。',
                'flow' => 'flow-teacher-see-week',
            ],
            'ログインする事務は間違ったパスワードでは入れない' => [
                'uri' => 'app://self/login#link=self:doLoginOffice?' . self::credentials('office', 'wrong'),
                'code' => 401,
                'path' => '/login-office',
                'body' => ['message' => self::FAILED],
                'description' => 'パスワードが違う事務は、ログインできず理由を 1 文で伝えられる。',
                'flow' => 'flow-office-register-student',
            ],
            'ログインする事務は知らない ID でも同じ文で断られる' => [
                'uri' => 'app://self/login#link=self:doLoginOffice?' . self::credentials('nobody'),
                'code' => 401,
                'path' => '/login-office',
                'body' => ['message' => self::FAILED],
                'description' => '登録のない事務の ID は、パスワードの間違いと同じ文で断られる。',
                'flow' => 'flow-office-register-student',
            ],
            'ログインした保護者はログアウトするとログインの画面に戻る' => [
                'uri' => 'app://self/login#link=self:doLoginGuardian?' . self::credentials('090-1111-2222') . ',self:doLogout',
                'code' => 200,
                'path' => '/login',
                'body' => [],
                'description' => '保護者が、ログアウトして、ログインの画面に戻る。',
                'flow' => 'flow-guardian-see-schedule',
            ],
            '体験の申込者は名前と電話番号で申し込むとすぐ受け付けられる' => [
                'uri' => 'app://self/trial-form#link=self:doApplyTrial?' . http_build_query(['applicantName' => '小林 はるか', 'applicantPhone' => '090-7777-8888', 'applicantNote' => 'ピアノ']),
                'code' => 200,
                'path' => '/trial-accepted',
                'body' => ['message' => '体験レッスンの申込を受け付けました。教室から電話で日時をお知らせします。'],
                'description' => 'ログインしていない人が、名前と電話番号と希望の楽器を書いて、体験レッスンを申し込む。',
                'flow' => 'flow-visitor-apply-trial',
            ],
            '体験の申込者は希望の楽器やひとことを書かなくても申し込める' => [
                'uri' => 'app://self/trial-form#link=self:doApplyTrial?' . http_build_query(['applicantName' => '小林 はるか', 'applicantPhone' => '090-7777-8888']),
                'code' => 200,
                'path' => '/trial-accepted',
                'body' => ['message' => '体験レッスンの申込を受け付けました。教室から電話で日時をお知らせします。'],
                'description' => '希望の楽器やひとことは任意で、書かなくても受け付けられる。',
                'flow' => 'flow-visitor-apply-trial',
            ],
            '体験の申込者は同じ名前と電話番号で続けて申し込んでも同じ結果になる' => [
                'uri' => 'app://self/trial-form#link=self:doApplyTrial?' . self::trial() . ',self:goTrialForm,self:doApplyTrial?' . self::trial(),
                'code' => 200,
                'path' => '/trial-accepted',
                'body' => ['message' => '体験レッスンの申込を受け付けました。教室から電話で日時をお知らせします。'],
                'description' => '同じ名前と電話番号で 2 回申し込んでも、2 回目も同じ受付の文が出る。申込が 1 件のままなのは PHPUnit で確かめる。',
                'flow' => 'flow-visitor-apply-trial',
            ],
        ];
    }

    /** @return array<string, Story> */
    public static function apiOnly(): array
    {
        return [
            'ブックマークや案内からログインの画面を開き直せる' => [
                'uri' => 'app://self/login#link=self:goLogin',
                'code' => 200,
                'path' => '/login',
                'body' => [],
                'description' => 'ログインしていない人が、ログインの画面から、ログインの画面をもう一度開く。',
                'flow' => 'flow-guardian-see-schedule',
            ],
        ];
    }

    private static function credentials(string $loginId, string $password = FakeSqlQuery::PASSWORD): string
    {
        return http_build_query(['loginId' => $loginId, 'password' => $password]);
    }

    private static function trial(): string
    {
        return http_build_query(['applicantName' => '小林 はるか', 'applicantPhone' => '090-7777-8888', 'applicantNote' => 'ピアノ']);
    }
}
