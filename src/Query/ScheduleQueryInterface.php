<?php

declare(strict_types=1);

namespace Music\School\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface ScheduleQueryInterface
{
    /** @return list<array<string, mixed>> */
    #[DbQuery('leave_list')]
    public function leaves(): array;

    /**
     * Without the unbooked slots of a day the teacher is on leave.
     *
     * @return list<array<string, mixed>>
     */
    #[DbQuery('slot_list')]
    public function slots(): array;

    /** @return list<array<string, mixed>> */
    #[DbQuery('booking_list')]
    public function bookings(): array;

    /** @return list<array<string, mixed>> */
    #[DbQuery('absence_list')]
    public function absences(): array;

    /** @return list<array<string, mixed>> */
    #[DbQuery('attendance_list')]
    public function attendances(): array;

    /** @return list<array<string, mixed>> */
    #[DbQuery('notebook_list')]
    public function notebooks(): array;

    /**
     * Oldest first.
     *
     * @return list<array<string, mixed>>
     */
    #[DbQuery('trial_list')]
    public function trials(): array;
}
