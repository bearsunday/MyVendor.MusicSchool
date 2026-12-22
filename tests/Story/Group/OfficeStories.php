<?php

declare(strict_types=1);

namespace Music\School\Story\Group;

use Music\School\Story\Stories;

use function http_build_query;

/** @psalm-import-type Story from Stories */
final class OfficeStories
{
    /** 秋の発表会（rc-01）で、すでに出演順が決まっている 5 人 */
    private const array DECIDED = ['st-05' => 1, 'st-03' => 2, 'st-06' => 3, 'st-08' => 4, 'st-01' => 5];

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            ...self::students(),
            ...self::lessons(),
            ...self::withdrawals(),
            ...self::trials(),
            ...self::payments(),
            ...self::unpaid(),
            ...self::recitals(),
            ...self::order(),
        ];
    }

    /** @return array<string, Story> */
    public static function apiOnly(): array
    {
        return [
            'ログインしていない人は生徒の一覧を開けない' => [
                'uri' => 'app://self/students',
                'code' => 401,
                'path' => '/students',
                'body' => ['message' => 'ログインしてください'],
                'description' => 'ログインしていない人が生徒の一覧を開こうとすると、ログインを求められる。',
                'flow' => 'flow-office-register-student',
            ],
            '保護者は生徒の一覧を開けない' => [
                'uri' => 'app://self/students',
                'code' => 403,
                'path' => '/students',
                'body' => ['message' => 'この操作はできません'],
                'description' => '保護者は、保護者の電話番号が並ぶ生徒の一覧を開けない。',
                'flow' => 'flow-office-register-student',
            ],
            '講師は生徒の一覧を開けない' => [
                'uri' => 'app://self/students',
                'code' => 403,
                'path' => '/students',
                'body' => ['message' => 'この操作はできません'],
                'description' => '講師は、保護者の電話番号が並ぶ生徒の一覧を開けない。',
                'flow' => 'flow-office-register-student',
            ],
            '講師は未払いの一覧を開けない' => [
                'uri' => 'app://self/unpaid',
                'code' => 403,
                'path' => '/unpaid',
                'body' => ['message' => 'この操作はできません'],
                'description' => '事務ではない人は、月謝の未払いの一覧を開けない。',
                'flow' => 'flow-office-see-unpaid',
            ],
            '事務は存在しない生徒の毎週のレッスンを止められない' => [
                'uri' => 'app://self/students#link=self:doStopLessons?studentId=st-99',
                'code' => 404,
                'path' => '/student-withdrawal',
                'body' => ['message' => 'その生徒は見つかりません'],
                'description' => '一覧にない生徒の毎週のレッスンは止められない。',
                'flow' => 'flow-office-stop-lessons',
            ],
            '事務は存在しない生徒に担当を決められない' => [
                'uri' => 'app://self/students#link=self:doAssignLesson?' . http_build_query(self::lesson('st-99', 'tc-03', 'wed', '10:00')),
                'code' => 404,
                'path' => '/student-lesson',
                'body' => ['message' => 'その生徒は見つかりません'],
                'description' => '一覧にない生徒には、担当を決められない。',
                'flow' => 'flow-office-assign-lesson',
            ],
            '事務は存在しない講師を担当に決められない' => [
                'uri' => 'app://self/students#link=self:doAssignLesson?' . http_build_query(self::lesson('st-02', 'tc-99', 'wed', '10:00')),
                'code' => 404,
                'path' => '/student-lesson',
                'body' => ['message' => 'その講師は見つかりません'],
                'description' => '3 人の講師にいない人は、担当に決められない。',
                'flow' => 'flow-office-assign-lesson',
            ],
            '事務は存在しない体験の申込を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-99', 'tc-03', '2026-12-24', '10:00')),
                'code' => 404,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その申込は見つかりません'],
                'description' => '一覧にない体験の申込は、割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は存在しない講師を体験に割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-99', '2026-12-24', '10:00')),
                'code' => 404,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その講師は見つかりません'],
                'description' => '3 人の講師にいない人は、体験に割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は存在しない生徒の入金を記録できない' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(self::payment('st-99')),
                'code' => 404,
                'path' => '/payments',
                'body' => ['message' => 'その生徒は見つかりません'],
                'description' => '一覧にない生徒の入金は記録できない。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務は存在しない発表会の申込を開けない' => [
                'uri' => 'app://self/recitals#link=self:goRecitalEntries?recitalId=rc-99',
                'code' => 404,
                'path' => '/recital-entries',
                'body' => ['message' => 'その発表会は見つかりません'],
                'description' => '一覧にない発表会の申込は開けない。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務は申し込んでいない生徒に出演順を付けられない' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-02' => 6])),
                'code' => 404,
                'path' => '/recital-order',
                'body' => ['message' => 'その生徒は申し込んでいません'],
                'description' => 'その発表会に申し込んでいない生徒には、出演順を付けられない。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は存在しない発表会の出演順を決められない' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-99', ['st-09' => 6])),
                'code' => 404,
                'path' => '/recital-order',
                'body' => ['message' => 'その発表会は見つかりません'],
                'description' => '一覧にない発表会の出演順は決められない。',
                'flow' => 'flow-office-order-recital',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function students(): array
    {
        return [
            '事務が初めての保護者の生徒を登録する' => [
                'uri' => 'app://self/students#link=self:doRegisterStudent?' . http_build_query([
                    'studentName' => '青木 はな',
                    'guardianName' => '青木 一郎',
                    'guardianPhone' => '090-7777-8888',
                    'password' => 'pass-word-1',
                ]),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'page' => 2,
                    'students.6.studentId' => 'st-N02',
                    'students.6.studentName' => '青木 はな',
                    'students.6.guardianName' => '青木 一郎',
                    'students.6.guardianPhone' => '090-7777-8888',
                    'students.6.enrolledOn' => '2026-12-22',
                ],
                'description' => '事務が、生徒の名前・保護者の名前・電話番号とパスワードを書いて登録する。登録した日が入会日になり、一覧の最後に載る。',
                'flow' => 'flow-office-register-student',
            ],
            '事務が同じ電話番号の保護者の 2 人目の子どもを登録する' => [
                'uri' => 'app://self/students#link=self:doRegisterStudent?' . http_build_query([
                    'studentName' => '山田 ゆうき',
                    'guardianName' => '山田 花子',
                    'guardianPhone' => '090-1111-2222',
                ]),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'students.6.studentId' => 'st-N01',
                    'students.6.studentName' => '山田 ゆうき',
                    'students.6.guardianName' => '山田 花子',
                    'students.6.guardianPhone' => '090-1111-2222',
                ],
                'description' => 'すでにある電話番号なら、パスワードは書かずに、同じ保護者の子どもとして登録できる。',
                'flow' => 'flow-office-register-student',
            ],
            '事務は同じ保護者の同じ名前の生徒を登録できない' => [
                'uri' => 'app://self/students#link=self:doRegisterStudent?' . http_build_query([
                    'studentName' => '山田 さくら',
                    'guardianName' => '山田 花子',
                    'guardianPhone' => '090-1111-2222',
                ]),
                'code' => 409,
                'path' => '/students',
                'body' => ['message' => 'その生徒はすでに登録されています'],
                'description' => '同じ生徒の名前と保護者の組は、2 つ登録できない。',
                'flow' => 'flow-office-register-student',
            ],
            '事務は電話番号が違っても同じ名前の組の生徒を登録できない' => [
                'uri' => 'app://self/students#link=self:doRegisterStudent?' . http_build_query([
                    'studentName' => '田中 こうき',
                    'guardianName' => '田中 一郎',
                    'guardianPhone' => '080-0000-0000',
                    'password' => 'pass-word-1',
                ]),
                'code' => 409,
                'path' => '/students',
                'body' => ['message' => 'その生徒はすでに登録されています'],
                'description' => '保護者の電話番号が違っても、同じ生徒の名前と保護者の名前の組は、2 つ登録できない。',
                'flow' => 'flow-office-register-student',
            ],
            '事務は退会させた生徒を登録し直せる' => [
                'uri' => 'app://self/students#link=self:doStopLessons?' . http_build_query(['studentId' => 'st-03'])
                    . ',self:doRegisterStudent?' . http_build_query([
                        'studentName' => '田中 こうき',
                        'guardianName' => '田中 一郎',
                        'guardianPhone' => '080-3333-4444',
                    ]),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'page' => 2,
                    'students.6.studentId' => 'st-N01',
                    'students.6.studentName' => '田中 こうき',
                    'students.6.guardianPhone' => '080-3333-4444',
                    'students.6.enrolledOn' => '2026-12-22',
                ],
                'description' => '担当の講師や曜日・時間を変えたいときは、生徒を退会させて登録し直す。退会した記録は残り、一覧の最後に新しく載る。',
                'flow' => ['flow-office-stop-lessons', 'flow-office-register-student'],
            ],
            '事務は初めての電話番号をパスワードなしで登録できない' => [
                'uri' => 'app://self/students#link=self:doRegisterStudent?' . http_build_query([
                    'studentName' => '青木 はな',
                    'guardianName' => '青木 一郎',
                    'guardianPhone' => '090-7777-8888',
                ]),
                'code' => 409,
                'path' => '/students',
                'body' => ['message' => '保護者の電話番号が初めてなので、パスワードを 8 文字以上で書いてください'],
                'description' => '保護者の電話番号が初めてのときは、パスワードが要る。',
                'flow' => 'flow-office-register-student',
            ],
            '事務が生徒の一覧の 2 ページ目を開く' => [
                'uri' => 'app://self/students#link=self:goStudentList?page=2',
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'page' => 2,
                    'lastPage' => 2,
                    'students.0.studentId' => 'st-21',
                    'students.5.studentId' => 'st-26',
                ],
                'description' => '生徒の一覧は 1 ページ 20 件で、21 人目からは次のページに出る。',
                'flow' => 'flow-office-register-student',
            ],
            '事務が生徒の一覧の最初のページを開く' => [
                'uri' => 'app://self/students',
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'students.0.studentId' => 'st-01',
                    'students.0.guardianPhone' => '090-1111-2222',
                    'students.0.teacherName' => '佐藤 先生',
                    'students.0.weekday' => 'thu',
                    'students.0.startTime' => '15:00',
                    'students.1.studentId' => 'st-02',
                    'students.3.withdrawnOn' => '2026-11-30',
                    'students.19.studentId' => 'st-20',
                ],
                'description' => '事務が、登録した順の生徒の一覧を開く。保護者の電話番号と担当が並び、退会した生徒には退会日が付く。',
                'flow' => 'flow-office-register-student',
            ],
            '事務が範囲外のページを開くと最後のページになる' => [
                'uri' => 'app://self/students#link=self:goStudentList?page=99',
                'code' => 200,
                'path' => '/students',
                'body' => ['page' => 2],
                'description' => '範囲外のページを開くと、最後のページに丸められる。',
                'flow' => 'flow-office-register-student',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function lessons(): array
    {
        return [
            '事務が生徒の担当の講師と曜日・時間を決める' => [
                'uri' => 'app://self/students#link=self:doAssignLesson?' . http_build_query(self::lesson('st-02', 'tc-03', 'wed', '10:00')),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'students.1.studentId' => 'st-02',
                    'students.1.teacherName' => '高木 先生',
                    'students.1.weekday' => 'wed',
                    'students.1.startTime' => '10:00',
                ],
                'description' => '事務が、生徒に講師・曜日・開始時刻を決める。一覧の生徒に担当が付く。',
                'flow' => 'flow-office-assign-lesson',
            ],
            '事務は同じ講師の同じ曜日・時間に 2 人目を入れられない' => [
                'uri' => 'app://self/students#link=self:doAssignLesson?' . http_build_query(self::lesson('st-02', 'tc-01', 'thu', '15:00')),
                'code' => 409,
                'path' => '/student-lesson',
                'body' => ['message' => 'その時間はもう埋まっています'],
                'description' => '同じ講師の同じ曜日・時間は、先に入った生徒がいると断られる。',
                'flow' => 'flow-office-assign-lesson',
            ],
            '事務は担当が決まった生徒の担当を変えられない' => [
                'uri' => 'app://self/students#link=self:doAssignLesson?' . http_build_query(self::lesson('st-01', 'tc-03', 'wed', '10:00')),
                'code' => 409,
                'path' => '/student-lesson',
                'body' => ['message' => 'この生徒にはすでに決めてあります。変えたいときは退会させて、登録し直してください'],
                'description' => '1 人の生徒に決められるのは 1 つだけで、決めてから変えられない。',
                'flow' => 'flow-office-assign-lesson',
            ],
            '事務は退会した生徒に担当を決められない' => [
                'uri' => 'app://self/students#link=self:doAssignLesson?' . http_build_query(self::lesson('st-04', 'tc-03', 'wed', '10:00')),
                'code' => 409,
                'path' => '/student-lesson',
                'body' => ['message' => '退会した生徒には決められません'],
                'description' => '退会した生徒には、毎週のレッスンを決められない。',
                'flow' => 'flow-office-assign-lesson',
            ],
            '事務は止めた生徒の同じ講師・曜日・時間に別の生徒を入れる' => [
                'uri' => 'app://self/students#link=self:doStopLessons?' . http_build_query(['studentId' => 'st-01'])
                    . ',self:doAssignLesson?' . http_build_query(self::lesson('st-02', 'tc-01', 'thu', '15:00')),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'students.0.studentId' => 'st-01',
                    'students.0.withdrawnOn' => '2026-12-22',
                    'students.1.studentId' => 'st-02',
                    'students.1.teacherName' => '佐藤 先生',
                    'students.1.weekday' => 'thu',
                    'students.1.startTime' => '15:00',
                ],
                'description' => '退会した生徒の毎週のレッスンを止めると、同じ講師・曜日・時間に別の生徒を入れられる。',
                'flow' => ['flow-office-stop-lessons', 'flow-office-assign-lesson'],
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function withdrawals(): array
    {
        return [
            '事務が退会した生徒の毎週のレッスンを止める' => [
                'uri' => 'app://self/students#link=self:doStopLessons?' . http_build_query(['studentId' => 'st-03']),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'students.2.studentId' => 'st-03',
                    'students.2.withdrawnOn' => '2026-12-22',
                ],
                'description' => '事務が、退会した生徒の毎週のレッスンを止める。一覧で担当が外れ、退会日が付く。',
                'flow' => 'flow-office-stop-lessons',
            ],
            '事務が同じ生徒の毎週のレッスンを 2 回止めても同じ結果になる' => [
                'uri' => 'app://self/students#link=self:doStopLessons?' . http_build_query(['studentId' => 'st-03'])
                    . ',self:doStopLessons?' . http_build_query(['studentId' => 'st-03']),
                'code' => 200,
                'path' => '/students',
                'body' => [
                    'students.2.studentId' => 'st-03',
                    'students.2.withdrawnOn' => '2026-12-22',
                ],
                'description' => '同じ生徒を 2 回止めても、1 回目と同じ結果になる。',
                'flow' => 'flow-office-stop-lessons',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function trials(): array
    {
        return [
            '事務が体験の申込を古い順に見る' => [
                'uri' => 'app://self/trial-requests',
                'code' => 200,
                'path' => '/trial-requests',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'requests.0.trialRequestId' => 'tr-01',
                    'requests.0.assigned' => true,
                    'requests.0.teacherName' => '佐藤 先生',
                    'requests.0.lessonDate' => '2026-12-26',
                    'requests.0.startTime' => '10:00',
                    'requests.2.trialRequestId' => 'tr-03',
                    'requests.2.applicantName' => '中村 あおい',
                    'requests.2.applicantPhone' => '080-4082-5058',
                    'requests.2.assigned' => false,
                    'requests.19.trialRequestId' => 'tr-20',
                ],
                'description' => '事務が、体験の申込を古い順に見る。申込者の名前と電話番号と、割り当て済みかどうかが出る。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務が体験の申込の 2 ページ目を開く' => [
                'uri' => 'app://self/trial-requests#link=self:goTrialRequests?page=2',
                'code' => 200,
                'path' => '/trial-requests',
                'body' => [
                    'page' => 2,
                    'requests.0.trialRequestId' => 'tr-21',
                    'requests.1.trialRequestId' => 'tr-22',
                ],
                'description' => '体験の申込は 1 ページ 20 件で、21 件目からは次のページに出る。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務が体験の申込に講師と時間を割り当てる' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2026-12-24', '10:00')),
                'code' => 200,
                'path' => '/trial-requests',
                'body' => [
                    'requests.2.trialRequestId' => 'tr-03',
                    'requests.2.assigned' => true,
                    'requests.2.teacherName' => '高木 先生',
                    'requests.2.lessonDate' => '2026-12-24',
                    'requests.2.startTime' => '10:00',
                ],
                'description' => '事務が、講師と日付と開始時刻を決めて体験の申込を割り当てる。申込が割り当て済みになる。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務が同じ内容で 2 回割り当てても同じ結果になる' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2026-12-24', '10:00'))
                    . ',self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2026-12-24', '10:00')),
                'code' => 200,
                'path' => '/trial-requests',
                'body' => [
                    'requests.2.assigned' => true,
                    'requests.2.teacherName' => '高木 先生',
                    'requests.2.lessonDate' => '2026-12-24',
                    'requests.2.startTime' => '10:00',
                ],
                'description' => '同じ申込に同じ内容で 2 回割り当てても、1 回目と同じ結果になる。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は割り当て済みの申込を別の内容で割り当て直せない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-01', 'tc-03', '2026-12-24', '10:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => 'この申込はすでに割り当てられています'],
                'description' => '割り当て済みの申込に、別の講師や時間を割り当てることはできない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は講師の毎週のレッスンと重なる時刻に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-01', '2026-12-31', '15:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その時間はもう埋まっています'],
                'description' => '講師の毎週のレッスンと同じ時刻には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は講師の空き枠と重なる時刻に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-01', '2026-12-26', '11:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その時間はもう埋まっています'],
                'description' => '講師が出した空き枠と同じ時刻には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は予約済みの振替と重なる時刻に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-01', '2026-12-26', '11:30')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その時間はもう埋まっています'],
                'description' => '予約済みの振替と同じ時刻には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務はほかの体験と重なる時刻に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-01', '2026-12-26', '10:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その時間はもう埋まっています'],
                'description' => 'ほかの体験レッスンと同じ時刻には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は講師の休みの日に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-01', '2026-12-25', '12:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => 'その時間はもう埋まっています'],
                'description' => '講師の休みの日には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は日曜に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2026-12-27', '10:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => '日曜は休みです'],
                'description' => '日曜には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は過ぎた時刻に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2026-12-22', '19:30')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => '割り当てられるのは、今から 8 週間先までの時刻です'],
                'description' => '今日でも、もう過ぎた時刻には体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は昨日の日付に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2026-12-21', '10:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => '割り当てられるのは、今から 8 週間先までの時刻です'],
                'description' => '昨日の日付には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は 8 週間先の最終日に体験を割り当てられる' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2027-02-16', '10:00')),
                'code' => 200,
                'path' => '/trial-requests',
                'body' => ['requests.2.assigned' => true, 'requests.2.lessonDate' => '2027-02-16'],
                'description' => '今日から 8 週間先の最終日には、体験を割り当てられる。',
                'flow' => 'flow-office-assign-trial',
            ],
            '事務は 8 週間先の翌日に体験を割り当てられない' => [
                'uri' => 'app://self/trial-requests#link=self:doAssignTrial?' . http_build_query(self::trial('tr-03', 'tc-03', '2027-02-17', '10:00')),
                'code' => 409,
                'path' => '/trial-assignment',
                'body' => ['message' => '割り当てられるのは、今から 8 週間先までの時刻です'],
                'description' => '8 週間先の最終日の翌日には、体験を割り当てられない。',
                'flow' => 'flow-office-assign-trial',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function payments(): array
    {
        return [
            '事務が月謝の入金を記録する' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(self::payment('st-01')),
                'code' => 200,
                'path' => '/unpaid',
                'body' => [
                    'month' => '2026-12',
                    'students.0.studentId' => 'st-02',
                    'students.1.studentId' => 'st-07',
                ],
                'description' => '事務が、生徒・月・金額・入金日を書いて入金を記録する。記録した生徒はその月の未払いの一覧から消える。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務が同じ内容で 2 回記録しても同じ結果になる' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(self::payment('st-01'))
                    . ',self:doRecordPayment?' . http_build_query(self::payment('st-01')),
                'code' => 200,
                'path' => '/unpaid',
                'body' => [
                    'month' => '2026-12',
                    'students.0.studentId' => 'st-02',
                ],
                'description' => '同じ生徒の同じ月を同じ内容で 2 回記録しても、1 回目と同じ結果になる。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務は同じ月を違う内容で記録できない' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(['amount' => 9000] + self::payment('st-03')),
                'code' => 409,
                'path' => '/payments',
                'body' => ['message' => 'その月はすでに記録されています'],
                'description' => '入金を記録した月に、違う内容で記録しようとすると断られる。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務は入会した月に入金を記録できる' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(['paymentMonth' => '2026-12'] + self::payment('st-02')),
                'code' => 200,
                'path' => '/unpaid',
                'body' => ['month' => '2026-12', 'students.0.studentId' => 'st-01', 'students.1.studentId' => 'st-07'],
                'description' => '入会した月には、入金を記録できる。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務は入会する前の月に入金を記録できない' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(['paymentMonth' => '2026-11'] + self::payment('st-02')),
                'code' => 409,
                'path' => '/payments',
                'body' => ['message' => '記録できるのは、入会した月から今月までです'],
                'description' => '入会した月より前の月には、入金を記録できない。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務はこれから先の月に入金を記録できない' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(['paymentMonth' => '2027-01'] + self::payment('st-01')),
                'code' => 409,
                'path' => '/payments',
                'body' => ['message' => '記録できるのは、入会した月から今月までです'],
                'description' => '今月より先の月には、入金を記録できない。',
                'flow' => 'flow-office-record-payment',
            ],
            '事務は未来の入金日を記録できない' => [
                'uri' => 'app://self/unpaid#link=self:doRecordPayment?' . http_build_query(['paidDate' => '2026-12-23'] + self::payment('st-01')),
                'code' => 409,
                'path' => '/payments',
                'body' => ['message' => '入金日は今日までです'],
                'description' => '入金日は今日までで、未来の日付は書けない。',
                'flow' => 'flow-office-record-payment',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function unpaid(): array
    {
        return [
            '事務が今月の未払いの生徒を見る' => [
                'uri' => 'app://self/unpaid',
                'code' => 200,
                'path' => '/unpaid',
                'body' => [
                    'month' => '2026-12',
                    'page' => 1,
                    'lastPage' => 2,
                    'students.0.studentId' => 'st-01',
                    'students.0.studentName' => '山田 さくら',
                    'students.0.guardianName' => '山田 花子',
                    'students.0.guardianPhone' => '090-1111-2222',
                    'students.1.studentId' => 'st-02',
                    'students.2.studentId' => 'st-07',
                    'students.19.studentId' => 'st-24',
                ],
                'description' => '事務が、今月の未払いの生徒を登録した順に見る。月の途中でも入金の記録がなければ出る。入金済みの生徒と退会した生徒は出ない。',
                'flow' => 'flow-office-see-unpaid',
            ],
            '事務が未払いの生徒の 2 ページ目を開く' => [
                'uri' => 'app://self/unpaid#link=self:goUnpaid?' . http_build_query(['month' => '2026-12', 'page' => 2]),
                'code' => 200,
                'path' => '/unpaid',
                'body' => ['page' => 2, 'students.0.studentId' => 'st-25', 'students.1.studentId' => 'st-26'],
                'description' => '未払いの生徒は 1 ページ 20 件で、21 人目からは次のページに出る。',
                'flow' => 'flow-office-see-unpaid',
            ],
            '事務が前の月の未払いの生徒を見る' => [
                'uri' => 'app://self/unpaid#link=self:goUnpaid?' . http_build_query(['month' => '2026-11']),
                'code' => 200,
                'path' => '/unpaid',
                'body' => ['month' => '2026-11', 'students' => []],
                'description' => '前の月へ移る。その月に通っていた生徒がみな入金済みなら、一覧は空になる。',
                'flow' => 'flow-office-see-unpaid',
            ],
            '事務は入会した月より前の未払いの生徒を選べない' => [
                'uri' => 'app://self/unpaid#link=self:goUnpaid?' . http_build_query(['month' => '2020-01']),
                'code' => 200,
                'path' => '/unpaid',
                'body' => ['month' => '2024-05'],
                'description' => '一番早い入会の月より前は選べず、その月になる。',
                'flow' => 'flow-office-see-unpaid',
            ],
            '事務は今月より先の未払いの生徒を選べない' => [
                'uri' => 'app://self/unpaid#link=self:goUnpaid?' . http_build_query(['month' => '2027-03']),
                'code' => 200,
                'path' => '/unpaid',
                'body' => ['month' => '2026-12'],
                'description' => '今月より先は選べず、今月になる。',
                'flow' => 'flow-office-see-unpaid',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function recitals(): array
    {
        return [
            '事務が生徒の一覧から発表会の一覧を開く' => [
                'uri' => 'app://self/students#link=self:goOfficeRecitals',
                'code' => 200,
                'path' => '/recitals',
                'body' => ['recitals.0.recitalId' => 'rc-01'],
                'description' => '事務が、生徒の一覧から、発表会の一覧を開く。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務が発表会の一覧を見る' => [
                'uri' => 'app://self/recitals',
                'code' => 200,
                'path' => '/recitals',
                'body' => [
                    'recitals.0.recitalId' => 'rc-01',
                    'recitals.0.recitalName' => '春の発表会',
                    'recitals.0.recitalAt' => '2027-03-21T13:00',
                    'recitals.0.capacity' => 20,
                    'recitals.0.entryCount' => 12,
                    'recitals.1.recitalId' => 'rc-02',
                    'recitals.1.entryCount' => 0,
                ],
                'description' => '事務が、発表会の一覧を日付順に見る。日時と定員と申込の人数が出る。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務が発表会の日時と定員を決めて登録する' => [
                'uri' => 'app://self/recitals#link=self:doOpenRecital?' . http_build_query(self::recital('秋の発表会', '2027-10-10T13:00', 15)),
                'code' => 200,
                'path' => '/recitals',
                'body' => [
                    'recitals.2.recitalId' => 'rc-N01',
                    'recitals.2.recitalName' => '秋の発表会',
                    'recitals.2.recitalAt' => '2027-10-10T13:00',
                    'recitals.2.capacity' => 15,
                    'recitals.2.entryCount' => 0,
                ],
                'description' => '事務が、発表会の名前・日付と開始時刻・定員を決めて登録する。申込が 0 人の発表会が一覧に載る。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務は同じ名前で同じ日付の発表会を登録できない' => [
                'uri' => 'app://self/recitals#link=self:doOpenRecital?' . http_build_query(self::recital('春の発表会', '2027-03-21T15:00', 15)),
                'code' => 409,
                'path' => '/recitals',
                'body' => ['message' => '同じ名前で同じ日付の発表会はすでにあります'],
                'description' => '同じ名前で同じ日付なら、開始時刻が違っても発表会は 2 つ登録できない。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務は同じ名前でも日付が違えば発表会を登録できる' => [
                'uri' => 'app://self/recitals#link=self:doOpenRecital?' . http_build_query(self::recital('春の発表会', '2028-03-19T13:00', 15)),
                'code' => 200,
                'path' => '/recitals',
                'body' => ['recitals.2.recitalId' => 'rc-N01', 'recitals.2.recitalAt' => '2028-03-19T13:00'],
                'description' => '同じ名前でも日付が違えば、発表会を登録できる。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務は明日の発表会を登録できる' => [
                'uri' => 'app://self/recitals#link=self:doOpenRecital?' . http_build_query(self::recital('冬の発表会', '2026-12-23T10:00', 10)),
                'code' => 200,
                'path' => '/recitals',
                'body' => ['recitals.0.recitalId' => 'rc-N01', 'recitals.0.recitalAt' => '2026-12-23T10:00'],
                'description' => '発表会の日付は今日より後なら選べる。明日の発表会は一覧の先頭に出る。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務は今日の発表会を登録できない' => [
                'uri' => 'app://self/recitals#link=self:doOpenRecital?' . http_build_query(self::recital('冬の発表会', '2026-12-22T22:00', 10)),
                'code' => 409,
                'path' => '/recitals',
                'body' => ['message' => '発表会の日付は、明日以降を選んでください'],
                'description' => '発表会の日付は今日より後で、今日の発表会は登録できない。',
                'flow' => 'flow-office-open-recital',
            ],
            '事務が発表会の申込の一覧を見る' => [
                'uri' => 'app://self/recitals#link=self:goRecitalEntries?recitalId=rc-01',
                'code' => 200,
                'path' => '/recital-entries',
                'body' => [
                    'recitalId' => 'rc-01',
                    'recitalName' => '春の発表会',
                    'entries.0.studentId' => 'st-05',
                    'entries.0.studentName' => '小林 ひな',
                    'entries.0.performanceOrder' => 1,
                    'entries.4.studentId' => 'st-01',
                    'entries.4.performanceOrder' => 5,
                    'entries.5.studentId' => 'st-09',
                    'entries.5.studentName' => '小林 りく',
                    'entries.11.studentId' => 'st-15',
                ],
                'description' => '事務が、発表会ごとの申込の一覧を見る。出演順が決まった生徒が番号順に並び、決まっていない生徒は申し込んだ順にあとへ続く。',
                'flow' => 'flow-office-open-recital',
            ],
        ];
    }

    /** @return array<string, Story> */
    private static function order(): array
    {
        return [
            '事務は全員の出演順を 1 つのフォームでまとめて決める' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', [
                    'st-05' => 12,
                    'st-03' => 11,
                    'st-06' => 10,
                    'st-08' => 9,
                    'st-01' => 8,
                    'st-09' => 7,
                    'st-10' => 6,
                    'st-11' => 5,
                    'st-12' => 4,
                    'st-13' => 3,
                    'st-14' => 2,
                    'st-15' => 1,
                ])),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => [
                    'entries.0.studentId' => 'st-15',
                    'entries.0.performanceOrder' => 1,
                    'entries.11.studentId' => 'st-05',
                    'entries.11.performanceOrder' => 12,
                ],
                'description' => '全員の番号を 1 度に決めると、決めた順に並ぶ。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は 2 人の出演順を入れ替えられる' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-05' => 2, 'st-03' => 1, 'st-06' => 3, 'st-08' => 4, 'st-01' => 5])),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => [
                    'entries.0.studentId' => 'st-03',
                    'entries.0.performanceOrder' => 1,
                    'entries.1.studentId' => 'st-05',
                    'entries.1.performanceOrder' => 2,
                ],
                'description' => '付けた番号のまま 2 人の番号を入れ替えても、同じ番号を 2 人に付けた扱いにならない。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は番号を空にした生徒を未定に戻せる' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-05' => 1, 'st-03' => '', 'st-06' => 3])),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => [
                    'entries.0.studentId' => 'st-05',
                    'entries.0.performanceOrder' => 1,
                    'entries.1.studentId' => 'st-06',
                    'entries.1.performanceOrder' => 3,
                ],
                'description' => '番号を空にした生徒と、フォームに入れなかった生徒は「未定」になる。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務が出演順を決める' => [
                'uri' => 'app://self/recitals#link=self:goRecitalEntries?recitalId=rc-01,self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', self::DECIDED + ['st-09' => 6])),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => [
                    'entries.5.studentId' => 'st-09',
                    'entries.5.performanceOrder' => 6,
                    'entries.6.studentId' => 'st-10',
                ],
                'description' => '事務が、申し込んだ生徒に出演順の番号を付ける。まだ付けていない生徒は「未定」のまま続く。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は付けた出演順をあとから変えられる' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-01' => 6] + self::DECIDED)),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => [
                    'entries.3.studentId' => 'st-08',
                    'entries.3.performanceOrder' => 4,
                    'entries.4.studentId' => 'st-01',
                    'entries.4.performanceOrder' => 6,
                ],
                'description' => '付けた出演順は、あとから変えられる。変えると前の番号は残らない。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務が同じ出演順を同じ生徒に 2 回付けても同じ結果になる' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', self::DECIDED))
                    . ',self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', self::DECIDED)),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => ['entries.4.studentId' => 'st-01', 'entries.4.performanceOrder' => 5],
                'description' => '同じ生徒に同じ番号を付け直しても、結果は変わらない。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は同じ出演順を 2 人に付けられない' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-09' => 1, 'st-01' => 1])),
                'code' => 409,
                'path' => '/recital-order',
                'body' => ['message' => 'その番号はすでに付けています'],
                'description' => '同じ番号を 2 人に付けようとすると断られ、1 人も保存されない。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は出演順を断られても前の出演順が変わらない' => [
                'uri' => 'app://self/recitals#link=self:goRecitalEntries?recitalId=rc-01,self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', self::DECIDED))
                    . ',new:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-09' => 1, 'st-01' => 1]))
                    . ',self:goOfficeRecitals,self:goRecitalEntries?recitalId=rc-01',
                'code' => 200,
                'path' => '/recital-entries',
                'body' => ['entries.0.studentId' => 'st-05', 'entries.0.performanceOrder' => 1, 'entries.4.studentId' => 'st-01', 'entries.4.performanceOrder' => 5, 'entries.5.studentId' => 'st-09'],
                'description' => '番号を断られたときは、1 人も保存されず、前の出演順がそのまま残る。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は申込の人数より大きい出演順を付けられない' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', ['st-09' => 13])),
                'code' => 409,
                'path' => '/recital-order',
                'body' => ['message' => '出演順は、1 番から申し込んだ人数までです'],
                'description' => '出演順は 1 番から申し込んだ人数までで、それより大きい番号は付けられない。',
                'flow' => 'flow-office-order-recital',
            ],
            '事務は申込の人数と同じ出演順を付けられる' => [
                'uri' => 'app://self/recital-entries?recitalId=rc-01#link=self:doOrderRecital?' . http_build_query(self::orderOf('rc-01', self::DECIDED + ['st-09' => 12])),
                'code' => 200,
                'path' => '/recital-entries',
                'body' => ['entries.5.studentId' => 'st-09', 'entries.5.performanceOrder' => 12],
                'description' => '申込の人数と同じ番号までは付けられる。',
                'flow' => 'flow-office-order-recital',
            ],
        ];
    }

    /** @return array{studentId: string, paymentMonth: string, amount: int, paidDate: string} */
    private static function payment(string $studentId): array
    {
        return ['studentId' => $studentId, 'paymentMonth' => '2026-12', 'amount' => 8000, 'paidDate' => '2026-12-22'];
    }

    /** @return array{studentId: string, teacherId: string, weekday: string, startTime: string} */
    private static function lesson(string $studentId, string $teacherId, string $weekday, string $startTime): array
    {
        return ['studentId' => $studentId, 'teacherId' => $teacherId, 'weekday' => $weekday, 'startTime' => $startTime];
    }

    /** @return array{trialRequestId: string, teacherId: string, lessonDate: string, startTime: string} */
    private static function trial(string $trialRequestId, string $teacherId, string $lessonDate, string $startTime): array
    {
        return ['trialRequestId' => $trialRequestId, 'teacherId' => $teacherId, 'lessonDate' => $lessonDate, 'startTime' => $startTime];
    }

    /** @return array{recitalName: string, recitalAt: string, capacity: int} */
    private static function recital(string $recitalName, string $recitalAt, int $capacity): array
    {
        return ['recitalName' => $recitalName, 'recitalAt' => $recitalAt, 'capacity' => $capacity];
    }

    /**
     * @param array<string, int|string> $performanceOrder order number by student id
     *
     * @return array{recitalId: string, performanceOrder: array<string, int|string>}
     */
    private static function orderOf(string $recitalId, array $performanceOrder): array
    {
        return ['recitalId' => $recitalId, 'performanceOrder' => $performanceOrder];
    }
}
