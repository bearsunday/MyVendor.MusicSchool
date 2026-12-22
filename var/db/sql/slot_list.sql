SELECT s.id AS slotId, s.teacher_id AS teacherId, s.slot_date AS lessonDate, s.start_time AS startTime
  FROM slots s
 WHERE EXISTS (SELECT 1 FROM makeup_bookings b WHERE b.slot_id = s.id)
    OR NOT EXISTS (SELECT 1 FROM teacher_leaves l WHERE l.teacher_id = s.teacher_id AND l.leave_date = s.slot_date)
 ORDER BY s.slot_date, s.start_time, s.teacher_id
