DELETE FROM slots
 WHERE id = :slotId
   AND NOT EXISTS (SELECT 1 FROM makeup_bookings WHERE slot_id = slots.id)
