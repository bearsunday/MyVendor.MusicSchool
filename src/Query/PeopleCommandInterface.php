<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface PeopleCommandInterface
{
    #[DbQuery('guardian_add')]
    public function addGuardian(string $guardianId, string $guardianName, string $guardianPhone, string $passwordHash): AffectedRows;

    #[DbQuery('student_add')]
    public function addStudent(string $studentId, string $studentName, string $guardianId, string $enrolledOn): AffectedRows;

    #[DbQuery('lesson_assign')]
    public function assignLesson(string $studentId, string $teacherId, string $weekday, string $startTime, string $fromDate): AffectedRows;

    /** Affects no row once the weekly lesson has ended. */
    #[DbQuery('lesson_stop')]
    public function stopLesson(string $studentId, string $untilDate): AffectedRows;

    /** Affects no row once the student has withdrawn. */
    #[DbQuery('student_withdraw')]
    public function withdrawStudent(string $studentId, string $withdrawnOn): AffectedRows;
}
