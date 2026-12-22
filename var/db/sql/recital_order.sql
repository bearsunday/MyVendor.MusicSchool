UPDATE recital_entries
   SET order_no = :performanceOrder
 WHERE recital_id = :recitalId
   AND student_id = :studentId
