<?php
/**
 * @var string|null $message
 * @var string $lessonId
 * @var string $studentName
 * @var string $lessonDate
 * @var string|null $notebookBody
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}連絡帳を書く - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($lessonId, $studentName, $lessonDate)): ?>
<section class="LessonNote page-narrow">
<h1>連絡帳を書く</h1>
<span class="lessonId" hidden>{{h $lessonId }}</span>
<div class="note-subject">
<h2 class="studentName">{{h $studentName }}</h2>
<time class="lessonDate" datetime="{{h $lessonDate }}">{{= render('partial/Day', ['date' => $lessonDate]) }}</time>
</div>
<form method="post" action="/notebook" class="doWriteNotebook form-stack">
{{= csrfField() }}
<input type="hidden" name="lessonId" value="{{h $lessonId }}" class="lessonId">
<label>連絡帳の本文 <textarea name="notebookBody" class="notebookBody" maxlength="500" required rows="8" autocomplete="off">{{h $notebookBody ?? '' }}</textarea><small class="hint">500 文字まで</small></label>
<button type="submit" title="連絡帳を書く">連絡帳を書く</button></form>
<nav class="page-links"><a href="/teacher-week" class="goTeacherWeek" title="週のレッスン表を見る">週のレッスン表を見る</a></nav>
</section>
<?php endif ?>
