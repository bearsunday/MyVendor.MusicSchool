<?php

declare(strict_types=1);

namespace Music\School\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use Music\School\Attribute\RequiredRole;
use Music\School\Query\PeopleCommandInterface;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Service\Auth\OfficeUser;
use Music\School\Service\Dates;
use Music\School\Service\Responder;
use Music\School\Service\StudentRoster;
use PDOException;

use function array_column;

#[NoHttpCache]
class StudentLesson extends ResourceObject
{
    private const string TAKEN = 'その時間はもう埋まっています';

    public function __construct(
        private readonly StudentRoster $roster,
        private readonly PeopleQueryInterface $people,
        private readonly PeopleCommandInterface $command,
        private readonly Dates $dates,
        private readonly Responder $responder,
    ) {
    }

    #[RequiredRole(OfficeUser::class)]
    #[JsonSchema(schema: 'studentRef.json', params: 'doAssignLesson.json')]
    public function onPost(string $studentId, string $teacherId, string $weekday, string $startTime): static
    {
        $student = $this->roster->find($studentId);
        if ($student === null) {
            return $this->responder->notFound($this, 'その生徒は見つかりません');
        }

        if (! isset(array_column($this->people->teachers(), 'teacherName', 'teacherId')[$teacherId])) {
            return $this->responder->notFound($this, 'その講師は見つかりません');
        }

        if ($student['withdrawnOn'] !== null) {
            return $this->responder->conflict($this, '退会した生徒には決められません');
        }

        foreach ($this->people->regularLessons() as $lesson) {
            if ($lesson['untilDate'] !== null) {
                continue;
            }

            if ($lesson['studentId'] === $studentId) {
                return $this->responder->conflict($this, 'この生徒にはすでに決めてあります。変えたいときは退会させて、登録し直してください');
            }

            if ($lesson['teacherId'] === $teacherId && $lesson['weekday'] === $weekday && $lesson['startTime'] === $startTime) {
                return $this->responder->conflict($this, self::TAKEN);
            }
        }

        try {
            $this->command->assignLesson($studentId, $teacherId, $weekday, $startTime, $this->dates->addDays($this->dates->today(), 1));
        } catch (PDOException) {
            return $this->responder->conflict($this, self::TAKEN);
        }

        return $this->responder->created($this, $this->roster->locate($studentId), ['studentId' => $studentId]);
    }
}
