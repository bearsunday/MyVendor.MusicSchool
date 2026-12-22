SELECT id AS trialRequestId, name AS applicantName, phone AS applicantPhone, note AS applicantNote,
       teacher_id AS teacherId, trial_date AS lessonDate, start_time AS startTime
  FROM trial_requests
 ORDER BY created_at, id
