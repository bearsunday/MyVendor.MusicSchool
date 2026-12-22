DELETE FROM slots
 WHERE teacher_id = :teacherId
   AND slot_date = :leaveDate
   AND NOT EXISTS (SELECT 1 FROM makeup_bookings WHERE slot_id = slots.id)
