SELECT recital_id AS recitalId, student_id AS studentId, order_no AS performanceOrder
  FROM recital_entries
 ORDER BY recital_id, order_no IS NULL, order_no, student_id
