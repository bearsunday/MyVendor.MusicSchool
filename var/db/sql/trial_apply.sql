INSERT OR IGNORE INTO trial_requests (id, name, phone, note, teacher_id, trial_date, start_time, created_at)
VALUES (:trialRequestId, :applicantName, :applicantPhone, :applicantNote, NULL, NULL, NULL, :createdAt)
