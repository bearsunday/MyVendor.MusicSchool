UPDATE student_lessons
   SET until_date = :untilDate
 WHERE student_id = :studentId
   AND until_date IS NULL
