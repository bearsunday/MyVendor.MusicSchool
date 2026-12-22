INSERT INTO notebooks (lesson_id, body, reply_body)
VALUES (:lessonId, :notebookBody, NULL)
ON CONFLICT (lesson_id) DO UPDATE SET body = excluded.body
