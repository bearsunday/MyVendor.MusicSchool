SELECT id AS guardianId, name AS guardianName, phone AS guardianPhone
  FROM guardians
 WHERE phone = :guardianPhone
