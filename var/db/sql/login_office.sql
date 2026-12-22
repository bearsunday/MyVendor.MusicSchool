SELECT name AS officeName, password_hash AS passwordHash
  FROM office_users
 WHERE login_id = :loginId
