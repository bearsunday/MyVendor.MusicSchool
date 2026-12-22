SELECT s.id AS studentId, s.name AS studentName, s.guardian_id AS guardianId, s.enrolled_on AS enrolledOn,
       s.withdrawn_on AS withdrawnOn, g.name AS guardianName, g.phone AS guardianPhone
  FROM students s
  JOIN guardians g ON g.id = s.guardian_id
 ORDER BY s.rowid
