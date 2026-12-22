<?php

declare(strict_types=1);

namespace Music\School;

/**
 * @psalm-type Row = array<string, mixed>
 * @psalm-type RowList = list<Row>
 * @psalm-type HomeLink = array{class: string, href: string, label: string}
 * @psalm-type Lesson = array{
 *     lessonId: string,
 *     lessonKind: 'regular'|'makeup'|'trial',
 *     lessonDate: string,
 *     startTime: string,
 *     endTime: string,
 *     teacherId: string,
 *     teacherName: string,
 *     studentId: string|null,
 *     studentName: string|null,
 *     guardianId: string|null,
 *     applicantName: string|null,
 *     lessonStatus: 'scheduled'|'absentReported'|'teacherLeave',
 *     slotId: string|null,
 *     originLessonId: string|null
 * }
 */
final class Types
{
}
