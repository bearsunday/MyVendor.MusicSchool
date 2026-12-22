INSERT OR IGNORE INTO recital_entries (recital_id, student_id, order_no)
SELECT r.id, :studentId, NULL
  FROM recitals r
 WHERE r.id = :recitalId
   AND (SELECT COUNT(*) FROM recital_entries e WHERE e.recital_id = r.id) < r.capacity
