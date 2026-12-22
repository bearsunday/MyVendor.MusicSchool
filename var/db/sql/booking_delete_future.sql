DELETE FROM makeup_bookings
 WHERE student_id = :studentId
   AND slot_id IN (SELECT id FROM slots WHERE slot_date > :after)
