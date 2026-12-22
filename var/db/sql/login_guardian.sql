SELECT id AS guardianId, name AS guardianName, phone AS guardianPhone, password_hash AS passwordHash
  FROM guardians
 WHERE phone = :guardianPhone
