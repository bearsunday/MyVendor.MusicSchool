<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface ScheduleCommandInterface
{
    /** Affects no row when the same applicant has already applied with the same name and phone. */
    #[DbQuery('trial_apply')]
    public function applyTrial(string $trialRequestId, string $applicantName, string $applicantPhone, string|null $applicantNote, string $createdAt): AffectedRows;

    /** Affects no row when the request is not yet assigned or already assigned differently. */
    #[DbQuery('trial_assign')]
    public function assignTrial(string $trialRequestId, string $teacherId, string $lessonDate, string $startTime): AffectedRows;

    /** Affects no row when the absence is already reported. */
    #[DbQuery('absence_report')]
    public function reportAbsence(string $lessonId, string $createdAt): AffectedRows;

    /** Fails on a slot or an absence that already has a booking. */
    #[DbQuery('booking_add')]
    public function addBooking(string $slotId, string $originLessonId, string $studentId): AffectedRows;

    #[DbQuery('booking_delete')]
    public function deleteBooking(string $slotId): AffectedRows;

    /** Removes the bookings of the student on slots after `$after`. */
    #[DbQuery('booking_delete_future')]
    public function deleteFutureBookings(string $studentId, string $after): AffectedRows;

    /** Fails on a time the teacher already offered. */
    #[DbQuery('slot_add')]
    public function addSlot(string $slotId, string $teacherId, string $lessonDate, string $startTime): AffectedRows;

    /** Affects no row on a slot that is booked or already gone. */
    #[DbQuery('slot_delete')]
    public function deleteSlot(string $slotId): AffectedRows;

    /** Removes the unbooked slots of the teacher on the day. */
    #[DbQuery('slot_delete_by_leave')]
    public function deleteUnbookedSlots(string $teacherId, string $leaveDate): AffectedRows;

    /** Affects no row when the day is already registered. */
    #[DbQuery('leave_add')]
    public function addLeave(string $teacherId, string $leaveDate): AffectedRows;

    #[DbQuery('attendance_record')]
    public function recordAttendance(string $lessonId, string $attendance): AffectedRows;

    /** Keeps the guardian's reply when the body is rewritten. */
    #[DbQuery('notebook_write')]
    public function writeNotebook(string $lessonId, string $notebookBody): AffectedRows;

    /** Affects no row when the notebook is not written. */
    #[DbQuery('notebook_reply')]
    public function replyNotebook(string $lessonId, string $replyBody): AffectedRows;
}
