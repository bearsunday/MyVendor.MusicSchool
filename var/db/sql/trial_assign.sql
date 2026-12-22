UPDATE trial_requests
   SET teacher_id = :teacherId, trial_date = :lessonDate, start_time = :startTime
 WHERE id = :trialRequestId
   AND teacher_id IS NULL
