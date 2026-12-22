UPDATE students
   SET withdrawn_on = :withdrawnOn
 WHERE id = :studentId
   AND withdrawn_on IS NULL
