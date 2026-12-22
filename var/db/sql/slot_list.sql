SELECT id AS slotId, teacher_id AS teacherId, slot_date AS lessonDate, start_time AS startTime
  FROM slots
 ORDER BY slot_date, start_time, teacher_id
