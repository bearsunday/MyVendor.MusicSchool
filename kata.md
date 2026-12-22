# 音楽教室（`music`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](https://github.com/bearsunday/BEAR.Kata/blob/1.x/index.md) で実装するかの対応。Kata の名前は `kata/<名前>.md` を指す。

| 遷移 | リソース | Kata |
|---|---|---|
| `goLogin` | `GET page:///login` | `page-resource-qiq-detail` |
| `doLoginGuardian` `doLoginTeacher` `doLoginOffice` | `POST page:///login-guardian` `login-teacher` `login-office` | `admin-session-login`（ID とパスワードに読み替える）`session-cookie-hardening` `admin-prg-form` |
| `doLogout` | `POST page:///logout` | `admin-session-login` `session-cookie-hardening` |
| `goTrialForm` | `GET page:///trial` | `page-resource-qiq-detail` |
| `doApplyTrial` | `PUT app://self/trial-request` | `api-put-tristate-input` `json-schema-validation` `db-command-write` |
| `goGuardianSchedule` | `GET app://self/guardian-schedule` | `api-get-hal-resource` `hal-link` `db-read-list-pager` |
| `doReportAbsence` | `PUT app://self/lesson-absence` | `state-transition-resource` `not-found-response` `db-command-write` |
| `goMakeupSlots` | `GET app://self/makeup-slots` | `api-get-hal-resource` `db-read-list-pager` `not-found-response` |
| `doBookMakeup` | `POST app://self/makeup-bookings` | `api-post-input-dto` `db-command-write` `db-transactional` |
| `doCancelMakeup` | `DELETE app://self/makeup-booking` | `api-delete-no-content` `db-command-write` |
| `goNotebookList` | `GET app://self/notebooks` | `db-read-list-pager` `db-entity-factory` |
| `doReplyNotebook` | `PUT app://self/notebook-reply` | `api-put-tristate-input` `json-schema-validation` |
| `goGuardianRecitals` | `GET app://self/guardian-recitals` | `api-get-hal-resource` `hal-link` |
| `doApplyRecital` | `PUT app://self/recital-entry` | `state-transition-resource` `db-transactional` |
| `goTuitionRecord` | `GET app://self/tuition` | `db-read-list-pager` |
| `goTeacherWeek` | `GET app://self/teacher-week` | `api-get-hal-resource` `hal-link` |
| `goLessonNote` | `GET app://self/lesson-note` | `api-get-hal-resource` `db-read-one-entity` |
| `doWriteNotebook` | `PUT app://self/notebook` | `api-put-tristate-input` `json-schema-validation` |
| `doRecordAttendance` | `PUT app://self/attendance` | `state-transition-resource` `json-schema-validation` |
| `doOfferSlot` | `PUT app://self/slot` | `db-command-write` `db-transactional` |
| `doWithdrawSlot` | `DELETE app://self/slot` | `api-delete-no-content` `not-found-response` |
| `doRegisterLeave` | `PUT app://self/teacher-leave` | `db-command-write` `db-transactional` |
| `goTeacherNotebooks` | `GET app://self/teacher-notebooks` | `db-read-list-pager` |
| `goStudentList` | `GET app://self/students` | `db-read-list-pager` `db-entity-factory` |
| `doRegisterStudent` | `POST app://self/students` | `api-post-input-dto` `json-schema-validation` `db-read-by-natural-key` `db-transactional` |
| `doAssignLesson` | `POST app://self/student-lesson` | `api-post-input-dto` `db-command-write` `db-transactional` |
| `doStopLessons` | `PUT app://self/student-withdrawal` | `state-transition-resource` `db-transactional` |
| `goTrialRequests` | `GET app://self/trial-requests` | `db-read-list-pager` |
| `doAssignTrial` | `PUT app://self/trial-assignment` | `db-command-write` `db-transactional` |
| `goUnpaid` | `GET app://self/unpaid` | `db-read-list-pager` |
| `doRecordPayment` | `POST app://self/payments` | `api-post-input-dto` `json-schema-validation` `db-command-write` |
| `goOfficeRecitals` | `GET app://self/recitals` | `api-get-hal-resource` |
| `doOpenRecital` | `POST app://self/recitals` | `api-post-input-dto` `json-schema-validation` `db-command-write` |
| `goRecitalEntries` | `GET app://self/recital-entries` | `api-get-hal-resource` `db-read-list-pager` |
| `doOrderRecital` | `PUT app://self/recital-order`（全員分を 1 回で送る） | `api-put-tristate-input` `json-schema-validation` `db-transactional` |

どの遷移にも共通して使う Kata: `semantic-fake-data`、`json-schema-generated`、`fake-sql-query`。HTML のページは `page-resource-list`、`page-resource-qiq-detail`、`admin-prg-form`。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答え。

| 問い | 決めたこと |
|---|---|
| 使う人の型 | 保護者（`GuardianUser`）、講師（`TeacherUser`）、事務（`OfficeUser`）、未ログイン（`Visitor`）の 4 つ。session が返すのは常に `UserInterface` で、各リソースは `instanceof` で絞る（`admin-auth-boundary`）。未ログインは 401、役が違う・他人のものは 403。 |
| ログインのやり方 | ID とパスワード。ぴったりの Kata が無い（`admin-session-login` は外部の認証）ので、`login` を役ごとに 3 つ（`login-guardian`・`login-teacher`・`login-office`）に分け、`state` の検証の代わりに `password_verify` で照合する。ID が無い場合とパスワードが違う場合は同じ 401 と同じ文にする。session id は login で回し、logout で破棄する（`session-cookie-hardening`）。 |
| パスワードの保存 | `password_hash`（`PASSWORD_DEFAULT`）。保護者のログイン ID は電話番号。講師と事務は最初から入れておく（seed）。 |
| 開発用のログイン | 環境変数で切り替えない。`fake-` のコンテキストのモジュールで、役ごとの決まった利用者を束縛する。 |
| ログインの回数制限 | 作らない。公開する前に `rate-limit-interceptor` を入れる。 |
| ID | `studentId`・`teacherId`・`trialRequestId`・`recitalId`・`slotId` はアプリが INSERT の前に発行する文字列（ULID）。`lessonId` は次の形。 |
| `lessonId` | 毎週のレッスンは `s-<studentId>-<日付>`、振替は `m-<slotId>`、体験は `t-<trialRequestId>`。日付ごとの毎週のレッスンは保存せず、`student_lessons` の曜日から毎回導く。休み・出欠・連絡帳・返事は `lessonId` を鍵に保存する。 |
| 時刻 | 日付と時刻は教室の日本の時刻のまま、日付（`YYYY-MM-DD`）と時刻（`HH:MM`）で持つ。記録した日時（`created_at`）だけ UTC。「今日」「今」は `ClockInterface` を注入して取り、テストでは固定する。 |
| 重なりの判定 | 講師の時間は、毎週のレッスン・空き枠・振替・体験・休みの日の 5 つが同じ時間を使わない。DB の一意索引で守れるもの（`uq_lessons_active_time`・`uq_slots_time`・`uq_bookings_slot`）は索引に任せ、種類をまたぐ重なりは 1 つのトランザクションの中で SQL で調べる。 |
| 退会 | `student_lessons.until_date` に今日を入れる（行は消さない）。有効な行だけに一意索引（`WHERE until_date IS NULL`）を張るので、空いた時間に別の生徒を入れられる。`students` の名前の一意索引も在籍中の行だけ（`uq_students_active_name`）なので、登録し直せる。今日より後の振替の予約は消して枠を空き枠に戻す。 |
| 休みの連絡 | `lesson_absences(lesson_id)` に入れる。始まった後、振替のレッスン、すでに休みのレッスンへの 2 回目（同じ結果）を区別する。連絡なしで休んだレッスンは、出欠が `absent` で `lesson_absences` が無い。 |
| 講師の休み | `teacher_leaves(teacher_id, leave_date)`。その日のレッスンは導くときに `teacherLeave` にする。予約済みの振替はその日の `bookings` を消して `teacherLeave` として残し、もう一度振替を選べる。予約のない空き枠は消す。 |
| 振替の対象 | `lessonStatus` が `absentReported` か `teacherLeave` のレッスン。期限は日付から 14 日（`makeupUntil`）。1 つのレッスンに予約は 1 つ（`uq_bookings_origin`）。 |
| 同じ枠を 2 人が選ぶ | `makeup_bookings.slot_id` を一意にし、後の人は 409。応答は「その枠はもう埋まりました」と空き枠の一覧への戻り。 |
| 定員 | 発表会の申込は、トランザクションの中で人数を数えて入れる。超えるときは 409。 |
| 出演順 | `recital_entries.order_no` を発表会ごとに一意（NULL は重複してよい）。順番は 1 から。 |
| 入金 | `payments(student_id, month)` が主キー。同じ内容は同じ結果（303）、違う内容は 409。 |
| 未払い | その月に在籍した生徒（入会月 ≦ 月 ≦ 退会月）で、`payments` にその月が無い生徒。 |
| 一覧の並び | 予定は日付と時刻、連絡帳と返事は新しい順、月謝は新しい月が先、未払いと生徒は登録順（最後の鍵に ID）、体験の申込は古い順、発表会は日付の近い順。 |
| ページング | 増え続ける一覧は 1 ページ 20 件。予定、週のレッスン表、空き枠、発表会は絞られるので全件を 1 ページに出す。範囲外の `page` は最初か最後に丸める。 |
| 書き込みの応答 | PUT と DELETE は遷移の `rt` の状態へ `303` と `Location`、body は空。作成（POST）は `201` と `Location`、body は作ったものの id。ログインは成功で `303`、失敗で 401。ただし 404・409・403・401 の body は `message` を持つ。 |
| 専用のパス | ページが POST する遷移は専用のパスを持つ。App と Page で同じパス（`lesson-absence`、`makeup-booking`、`slot`、`attendance` など上の表のとおり）。 |
| 入力の検査 | 入力のスキーマは `var/json_schema/` に決まりから書く。文字数、必須、電話番号の形（数字とハイフン）、月の形、金額の範囲、出欠の値。 |
| `#[Embed]` | 使わない。body はリテラルの配列。 |
| link rel | ALPS の遷移の id をそのまま使う。 |
| password の扱い | `StudentList` の `password` は入力だけ。応答にも golden にも、パスワードもそのハッシュも入れない。 |

## 実装の構え

- 毎週のレッスンは `student_lessons` から日付を導く（レッスンの行は持たない）。振替・休み・出欠は日付つきの行で重ねる。
- Fake（`var/fake/`）は表の中身を `bin/gen-fake.php` が決定的に作り、画面ごとの見本はその表から導く。本物の DB（`var/db/sql/`）と同じ答えになることを、同じ row を Fake・実 DB・HTTP の 3 通りで流して確かめる。
- ページ（`src/Resource/Page/`）は App の同じパスのリソースを呼び、書き込みの `201` は `303` に直す。


## BDR の対応表

- エンティティ: `Guardian(guardianId, guardianName, guardianPhone)`、`Student(studentId, studentName, guardianId, enrolledOn, withdrawnOn)`、`WeeklyLesson(studentId, teacherId, weekday, startTime, fromDate, untilDate)`、`Lesson(lessonId, lessonDate, startTime, endTime, lessonKind, lessonStatus, attendance)`、`Slot(slotId, teacherId, lessonDate, startTime)`、`Notebook(lessonId, notebookBody, replyBody)`、`TrialRequest(trialRequestId, applicantName, applicantPhone, applicantNote, teacherId, lessonDate, startTime)`、`Recital(recitalId, recitalName, recitalAt, capacity)`、`RecitalEntry(recitalId, studentId, performanceOrder)`、`Payment(studentId, paymentMonth, amount, paidDate)`
- テーブル: `guardians(id, name, phone UNIQUE, password_hash)`、`teachers(id, name, login_id UNIQUE, password_hash)`、`office_users(id, login_id UNIQUE, password_hash)`、`students(id, name, guardian_id FK, enrolled_on, withdrawn_on, UNIQUE(guardian_id, name))`、`student_lessons(student_id FK, teacher_id FK, weekday, start_time, from_date, until_date)`、`lesson_absences(lesson_id PK, reported_at)`、`teacher_leaves(teacher_id, leave_date, PK(teacher_id, leave_date))`、`slots(id, teacher_id, slot_date, start_time, UNIQUE(teacher_id, slot_date, start_time))`、`makeup_bookings(id, slot_id UNIQUE, student_id, origin_lesson_id UNIQUE)`、`attendances(lesson_id PK, value)`、`notebooks(lesson_id PK, teacher_id, body, written_at)`、`notebook_replies(lesson_id PK, body, written_at)`、`trial_requests(id, name, phone, note, teacher_id, trial_date, start_time, UNIQUE(name, phone))`、`recitals(id, name, held_date, held_time, capacity, UNIQUE(name, held_date))`、`recital_entries(recital_id, student_id, order_no, UNIQUE(recital_id, order_no), PK(recital_id, student_id))`、`payments(student_id, month, amount, paid_date, PK(student_id, month))`

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `Login` | なし | 入力だけ |
| `TrialForm` | なし | 入力だけ |
| `TrialAccepted` | なし | 文だけ |
| `GuardianSchedule` | `ScheduleQueryInterface::guardian()` → `schedule_guardian` | 子どもごとの毎週のレッスン（`student_lessons` から日付を導く）と振替、休みの連絡（`lesson_absences`）、講師の休み（`teacher_leaves`）。`makeupUntil` |
| `MakeupSlots` | `SlotQueryInterface::makeupOptions()` → `slot_makeup_options` | 休んだレッスンの `makeupUntil` までの、予約のない空き枠 |
| `NotebookList` | `NotebookQueryInterface::byGuardian()` → `notebook_by_guardian` | レッスンごとの連絡帳と返事、`page` `lastPage` |
| `GuardianRecitals` | `RecitalQueryInterface::forGuardian()` → `recital_for_guardian` | 受付中の発表会、申込済みか、出演順（未定は空） |
| `TuitionRecord` | `PaymentQueryInterface::byStudent()` → `payment_by_student` | 入会月から今月までの月、入金の状態 |
| `TeacherWeek` | `ScheduleQueryInterface::teacherWeek()` → `schedule_teacher_week` | 週の毎週のレッスン、振替、体験、空き枠、出欠、連絡帳の有無 |
| `LessonNote` | `NotebookQueryInterface::item()` → `notebook_item` | 1 件のレッスンの生徒の名前と連絡帳、返事 |
| `TeacherNotebooks` | `NotebookQueryInterface::byTeacher()` → `notebook_by_teacher` | 自分が書いた連絡帳と返事、`page` `lastPage` |
| `StudentList` | `StudentQueryInterface::list()` → `student_list` | 生徒、保護者、担当、入会日、退会日、`page` `lastPage` |
| `TrialRequests` | `TrialQueryInterface::list()` → `trial_list` | 申込、割り当て、`page` `lastPage` |
| `Unpaid` | `PaymentQueryInterface::unpaid()` → `payment_unpaid` | その月に在籍し入金のない生徒 |
| `OfficeRecitals` | `RecitalQueryInterface::forOffice()` → `recital_for_office` | 発表会と申込の人数 |
| `RecitalEntries` | `RecitalQueryInterface::entries()` → `recital_entries` | 申し込んだ生徒と出演順 |
| （状態ではない） | `StudentQueryInterface::byGuardianPhone()` → `guardian_by_phone` | `doRegisterStudent` で保護者が既にいるかを調べる |
| （状態ではない） | `AuthQueryInterface::byLoginId()` → `login_by_id` | 役ごとのログインの照合 |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doLoginGuardian` | なし（照合は `login_by_id`、session に利用者を入れる） | なし | 同じ利用者で 303 |
| `doLoginTeacher` | なし | なし | 同じ |
| `doLoginOffice` | なし | なし | 同じ |
| `doLogout` | なし（session と cookie を捨てる） | なし | 同じ結果 |
| `doApplyTrial` | `TrialCommandInterface::apply()` → `trial_apply` | `UNIQUE(name, phone)` | 1 件のまま |
| `doReportAbsence` | `AbsenceCommandInterface::report()` → `absence_report` | `lesson_id` が主キー | 同じ結果 |
| `doBookMakeup` | `MakeupCommandInterface::book()` → `makeup_book` | `slot_id` が一意、`origin_lesson_id` が一意 | 409 |
| `doCancelMakeup` | `MakeupCommandInterface::cancel()` → `makeup_cancel` | なし | 同じ結果 |
| `doReplyNotebook` | `NotebookCommandInterface::reply()` → `notebook_reply` | `lesson_id` が主キー（上書き） | 同じ結果 |
| `doApplyRecital` | `RecitalCommandInterface::apply()` → `recital_apply` | `PK(recital_id, student_id)`。定員はトランザクションで数える | 同じ結果（定員でも 1 回目と同じ） |
| `doWriteNotebook` | `NotebookCommandInterface::write()` → `notebook_write` | `lesson_id` が主キー（上書き）。体験（`t-` で始まる `lessonId`）と出席でないレッスンは書き込む前に 409 | 同じ結果 |
| `doRecordAttendance` | `AttendanceCommandInterface::record()` → `attendance_record` | `lesson_id` が主キー（上書き） | 同じ結果 |
| `doOfferSlot` | `SlotCommandInterface::offer()` → `slot_offer` | `UNIQUE(teacher_id, slot_date, start_time)`、ほかの 4 種類との重なりはトランザクションで調べる | 同じ結果 |
| `doWithdrawSlot` | `SlotCommandInterface::withdraw()` → `slot_withdraw` | 予約のある枠は消さない（`WHERE NOT EXISTS`） | 同じ結果（無ければ 404 にしない） |
| `doRegisterLeave` | `LeaveCommandInterface::register()` → `leave_register`、`slot_delete_unbooked`、`makeup_cancel_by_leave` | `PK(teacher_id, leave_date)` | 同じ結果 |
| `doRegisterStudent` | `StudentCommandInterface::register()` → `student_register`、`guardian_add` | `guardians.phone` が一意、在籍中の行だけの `UNIQUE(guardian_id, name)` | 409 |
| `doAssignLesson` | `LessonCommandInterface::assign()` → `lesson_assign` | 有効な行の `UNIQUE(student_id)` と `UNIQUE(teacher_id, weekday, start_time)`（`WHERE until_date IS NULL`） | 409 |
| `doStopLessons` | `LessonCommandInterface::stop()` → `lesson_stop`、`makeup_cancel_future` | `until_date` を今日にする。すでに止めてあれば変えない | 同じ結果 |
| `doAssignTrial` | `TrialCommandInterface::assign()` → `trial_assign` | 講師の時間の重なりをトランザクションで調べる | 同じ内容なら同じ結果 |
| `doRecordPayment` | `PaymentCommandInterface::record()` → `payment_record` | `PK(student_id, month)` | 同じ内容は同じ結果、違う内容は 409 |
| `doOpenRecital` | `RecitalCommandInterface::open()` → `recital_open` | `UNIQUE(name, held_date)` | 409 |
| `doOrderRecital` | `RecitalCommandInterface::clearOrders()` → `recital_order_clear`、`order()` → `recital_order` | 全員分を先に検査し、通ったら番号を空にしてから付け直す（入れ替えで一時的にぶつからない）。`UNIQUE(recital_id, order_no)` | 同じ結果 |

## 横断する Kata

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 使う。ログインは上の「ログインのやり方」。認可は、役の違いは `instanceof`（`admin-auth-boundary`）、持ち主の違いは各リソースの `owns()`（保護者は自分の子ども、講師は自分の担当と自分の枠）で 403 にする。`resource-permission-authorization` は外部の参照実装なので写さず、役と操作の対応は上の「事務だけができる操作」のとおり `OfficeUser` の型で絞る。 |
| CSRF | 使う。ページが POST・PUT・DELETE する遷移はすべて [`csrf-same-origin-protection`](https://github.com/bearsunday/BEAR.Kata/blob/1.x/kata/csrf-same-origin-protection.md) で守り、付け忘れを見つけるテストも入れる。体験の申込もログインはないが同じ。 |
| キャッシュ | 入れない。人ごとに答えが変わる。守ったリソースは `#[NoHttpCache]` を宣言し、`#[Cacheable]` 系は付けない（`guarded-resource-no-http-cache`）。 |
| 失敗の見せ方 | 見つからない 404、埋まっている 409、期限や定員の 409 は、body の `message` を、ページが元の一覧へのリンクと一緒に出す。入力の誤り 400、無いパス 404、未ログイン 401、権限なし 403 は `QiqErrorModule` が `templates/Error.php` で描く。「ログインしてください」「この操作はできません」と、その人の最初の画面へのリンクを出し、例外の message やパスは出さない（`error-status-mapping`）。 |
| 入口 | アプリの外から入るのは、ログイン（`goLogin`）と体験の申込（`goTrialForm`）だけ。`/` を開いたら、未ログインなら `/login`、ログイン済みなら役ごとの最初の画面（保護者は予定の一覧、講師は今週のレッスン表、事務は生徒の一覧）へ 303。 |
| 時刻 | 上の「時刻」のとおり。 |

## 補足: 子どもの選び方

| 問い | 決めたこと |
|---|---|
| 複数の子どもの見分け | 保護者の画面（`GuardianSchedule` `NotebookList` `TuitionRecord` `GuardianRecitals`）に自分の子どもの `studentId` と `studentName` を並べ、`goGuardianSchedule` `goNotebookList` `goTuitionRecord` `goGuardianRecitals` の `studentId` で切り替える。省くと登録順で最初の子ども。他人の子どもの `studentId` は 403。 |
