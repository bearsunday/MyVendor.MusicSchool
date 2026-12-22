SELECT student_id AS studentId, month AS paymentMonth, amount, paid_date AS paidDate
  FROM payments
 ORDER BY month DESC, student_id
