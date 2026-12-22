INSERT INTO attendances (lesson_id, value)
VALUES (:lessonId, :attendance)
ON CONFLICT (lesson_id) DO UPDATE SET value = excluded.value
