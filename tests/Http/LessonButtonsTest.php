<?php

declare(strict_types=1);

namespace Music\School\Http;

use BEAR\Resource\ResourceInterface;
use Music\School\Fake\ClockAtModule;
use Music\School\Injector;
use Music\School\Story\ActorModule;
use Music\School\Story\Stories;
use PHPUnit\Framework\TestCase;

use function preg_match_all;

/** A lesson carries the button of what can be done with it now: before it starts to the guardian, after it starts to the teacher. */
final class LessonButtonsTest extends TestCase
{
    public function testTheTeacherRecordsAttendanceOnceTheLessonStarts(): void
    {
        $lessonId = 's-st-06-2026-12-23';

        $this->assertNotContains($lessonId, $this->lessonsWith('doRecordAttendance', '/teacher-week', Stories::TEACHER, '2026-12-23T16:59:00+09:00'));
        $this->assertContains($lessonId, $this->lessonsWith('doRecordAttendance', '/teacher-week', Stories::TEACHER, '2026-12-23T17:00:00+09:00'));
    }

    public function testAnAbsenceKnownBeforehandIsNotRecordedBeforeTheLesson(): void
    {
        $this->assertNotContains('s-st-01-2026-12-24', $this->lessonsWith('doRecordAttendance', '/teacher-week', Stories::TEACHER, '2026-12-24T14:59:00+09:00'));
        $this->assertContains('s-st-01-2026-12-24', $this->lessonsWith('doRecordAttendance', '/teacher-week', Stories::TEACHER, '2026-12-24T15:00:00+09:00'));
    }

    public function testTheGuardianReportsAnAbsenceUntilTheLessonStarts(): void
    {
        $lessonId = 's-st-01-2026-12-31';

        $this->assertContains($lessonId, $this->lessonsWith('doReportAbsence', '/guardian-schedule', Stories::GUARDIAN, '2026-12-31T14:59:00+09:00'));
        $this->assertNotContains($lessonId, $this->lessonsWith('doReportAbsence', '/guardian-schedule', Stories::GUARDIAN, '2026-12-31T15:00:00+09:00'));
    }

    public function testTheGuardianCancelsAMakeupUntilItStarts(): void
    {
        $lessonId = 'm-sl-0107';

        $this->assertContains($lessonId, $this->lessonsWith('doCancelMakeup', '/guardian-schedule', Stories::GUARDIAN, '2026-12-28T16:59:00+09:00'));
        $this->assertNotContains($lessonId, $this->lessonsWith('doCancelMakeup', '/guardian-schedule', Stories::GUARDIAN, '2026-12-28T17:00:00+09:00'));
    }

    /** @return list<string> The lessons whose form of `$rel` is on the page */
    private function lessonsWith(string $rel, string $path, string $actor, string $now): array
    {
        $module = new ClockAtModule($now);
        $module->override(new ActorModule($actor));
        $view = (string) Injector::getOverrideInstance('fake-html-app', $module)->getInstance(ResourceInterface::class)->get('page://self' . $path);
        preg_match_all('/<form[^>]* class="' . $rel . '[^"]*">.*?name="lessonId" value="([^"]+)"/s', $view, $m);

        return $m[1];
    }
}
