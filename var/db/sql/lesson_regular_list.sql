SELECT student_id AS studentId, teacher_id AS teacherId, weekday, start_time AS startTime,
       from_date AS fromDate, until_date AS untilDate
  FROM student_lessons
 ORDER BY rowid
