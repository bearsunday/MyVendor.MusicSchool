<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface PeopleQueryInterface
{
    /** @return list<array<string, mixed>> */
    #[DbQuery('teacher_list')]
    public function teachers(): array;

    /**
     * Registration order, with the guardian of each student.
     *
     * @return list<array<string, mixed>>
     */
    #[DbQuery('student_list')]
    public function students(): array;

    /**
     * Every weekly lesson ever assigned, ended ones included.
     *
     * @return list<array<string, mixed>>
     */
    #[DbQuery('lesson_regular_list')]
    public function regularLessons(): array;

    /** @return array<string, mixed>|null */
    #[DbQuery('login_guardian', type: 'row')]
    public function guardianLogin(string $guardianPhone): array|null;

    /** @return array<string, mixed>|null */
    #[DbQuery('login_teacher', type: 'row')]
    public function teacherLogin(string $loginId): array|null;

    /** @return array<string, mixed>|null */
    #[DbQuery('login_office', type: 'row')]
    public function officeLogin(string $loginId): array|null;

    /** @return array<string, mixed>|null */
    #[DbQuery('guardian_by_phone', type: 'row')]
    public function guardianByPhone(string $guardianPhone): array|null;
}
