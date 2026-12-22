<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\PeopleCommandInterface;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\GuardianStudents;
use Music\School\Service\IdGeneratorInterface;
use Music\School\Service\PageSlicer;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;
use PDOException;

use function array_column;
use function array_map;
use function password_hash;

use const PASSWORD_DEFAULT;

#[NoHttpCache]
class Students extends ResourceObject
{
    public function __construct(
        private readonly StudentRoster $roster,
        private readonly GuardianStudents $guardianStudents,
        private readonly PeopleQueryInterface $people,
        private readonly PeopleCommandInterface $command,
        private readonly IdGeneratorInterface $ids,
        private readonly PageSlicer $pager,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[Link(rel: 'goStudentList', href: 'app://self/students{?page}')]
    #[Link(rel: 'doRegisterStudent', href: 'app://self/students', method: 'post')]
    #[Link(rel: 'doAssignLesson', href: 'app://self/student-lesson', method: 'post')]
    #[Link(rel: 'doStopLessons', href: 'app://self/student-withdrawal{?studentId}', method: 'put')]
    #[Link(rel: 'goTrialRequests', href: 'app://self/trial-requests{?page}')]
    #[Link(rel: 'goUnpaid', href: 'app://self/unpaid{?month,page}')]
    #[Link(rel: 'goOfficeRecitals', href: 'app://self/recitals')]
    #[Link(rel: 'doLogout', href: 'app://self/logout', method: 'post')]
    #[JsonSchema(schema: 'studentList.json')]
    public function onGet(int $page = 1): static
    {
        $teachers = array_column($this->people->teachers(), 'teacherName', 'teacherId');
        $weekly = [];
        foreach ($this->people->regularLessons() as $lesson) {
            if ($lesson['untilDate'] !== null) {
                continue;
            }

            $weekly[$lesson['studentId']] = $lesson;
        }

        $cut = $this->pager->slice($this->roster->all(), $page);
        $this->body = [
            'page' => $cut['page'],
            'lastPage' => $cut['lastPage'],
            'students' => array_map(static function (array $student) use ($weekly, $teachers): array {
                $lesson = $weekly[$student['studentId']] ?? null;

                return [
                    'studentId' => $student['studentId'],
                    'studentName' => $student['studentName'],
                    'guardianName' => $student['guardianName'],
                    'guardianPhone' => $student['guardianPhone'],
                ] + ($lesson === null ? [] : [
                    'teacherName' => $teachers[$lesson['teacherId']],
                    'weekday' => $lesson['weekday'],
                    'startTime' => $lesson['startTime'],
                ]) + [
                    'enrolledOn' => $student['enrolledOn'],
                ] + ($student['withdrawnOn'] === null ? [] : ['withdrawnOn' => $student['withdrawnOn']]);
            }, $cut['rows']),
        ];

        return $this;
    }

    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(schema: 'studentRef.json', params: 'doRegisterStudent.json')]
    public function onPost(string $studentName, string $guardianName, string $guardianPhone, string|null $password = null): static
    {
        $guardian = $this->people->guardianByPhone($guardianPhone);
        if ($guardian === null && ($password === null || $password === '')) {
            return $this->responder->conflict($this, '保護者の電話番号が初めてなので、パスワードを 8 文字以上で書いてください');
        }

        $guardianId = $guardian['guardianId'] ?? $this->ids->next('g');
        if ($guardian !== null) {
            foreach ($this->guardianStudents->of($guardianId) as $child) {
                if ($child['studentName'] === $studentName) {
                    return $this->responder->conflict($this, 'その生徒はすでに登録されています');
                }
            }
        }

        $studentId = $this->ids->next('st');
        try {
            if ($guardian === null) {
                $this->command->addGuardian($guardianId, $guardianName, $guardianPhone, password_hash($password, PASSWORD_DEFAULT));
            }

            $this->command->addStudent($studentId, $studentName, $guardianId, $this->dates->today());
        } catch (PDOException) {
            return $this->responder->conflict($this, 'その生徒はすでに登録されています');
        }

        return $this->responder->created($this, $this->roster->locate($studentId), ['studentId' => $studentId]);
    }
}
