SELECT id AS teacherId, name AS teacherName, password_hash AS passwordHash
  FROM teachers
 WHERE login_id = :loginId
