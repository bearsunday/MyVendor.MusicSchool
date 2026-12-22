<?php
/**
 * @var string|null $message
 * @var list<array{studentId: string, studentName: string}> $students
 * @var string $studentId
 * @var string $studentName
 * @var int $page
 * @var int $lastPage
 * @var list<array{lessonId: string, lessonDate: string, teacherName: string, notebookBody: string, replyBody?: string}> $notebooks
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}連絡帳 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($students, $studentId, $studentName, $page, $lastPage, $notebooks)): ?>
<section class="NotebookList page-narrow">
<?php $hasTabs = count($students) > 1 ?>
<?php if ($hasTabs): ?>
<nav class="child-tabs" aria-label="子ども">
  <?php foreach ($students as $student): ?>
  <a href="/notebooks?studentId={{h $student['studentId'] }}" class="goNotebookList" title="連絡帳を読む"{{= $student['studentId'] === $studentId ? ' aria-current="page"' : '' }}>{{h $student['studentName'] }}</a>
  <?php endforeach ?>
</nav>
<?php endif ?>
<span class="studentId" hidden>{{h $studentId }}</span>
<h1 class="studentName{{= $hasTabs ? ' visually-hidden' : '' }}">{{h $studentName }}</h1>
<?php if ($notebooks === []): ?>
<p class="message">連絡帳はまだありません。</p>
<?php else: ?>
<ul class="note-list">
  <?php foreach ($notebooks as $notebook): ?>
<li class="note">
<span class="lessonId" hidden>{{h $notebook['lessonId'] }}</span>
<p class="note-head"><time class="lessonDate" datetime="{{h $notebook['lessonDate'] }}">{{= render('partial/Day', ['date' => $notebook['lessonDate']]) }}</time> <span class="teacherName">{{h $notebook['teacherName'] }}</span></p>
<p class="notebookBody">{{h $notebook['notebookBody'] }}</p>
    <?php if (isset($notebook['replyBody'])): ?>
<p class="replyBody">{{h $notebook['replyBody'] }}</p>
<details class="reply-edit">
<summary>返事を書き直す</summary>
    <?php endif ?>
<form method="post" action="/notebook-reply" class="doReplyNotebook form-stack">
{{= csrfField() }}
<input type="hidden" name="lessonId" value="{{h $notebook['lessonId'] }}" class="lessonId">
<label>返事の本文 <textarea name="replyBody" class="replyBody" required maxlength="500" rows="3" autocomplete="off">{{h $notebook['replyBody'] ?? '' }}</textarea></label>
<button type="submit" title="連絡帳に返事を書く" class="button-quiet">連絡帳に返事を書く</button></form>
    <?php if (isset($notebook['replyBody'])): ?>
</details>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($lastPage > 1): ?>
<nav class="pager" aria-label="ページ">
  <?php if ($page > 1): ?>
<a href="/notebooks?studentId={{h $studentId }}&amp;page={{h $page - 1 }}" class="goNotebookList" title="連絡帳を読む" rel="prev">前へ</a>
  <?php endif ?>
<span class="pager-count"><span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span></span>
  <?php if ($page < $lastPage): ?>
<a href="/notebooks?studentId={{h $studentId }}&amp;page={{h $page + 1 }}" class="goNotebookList" title="連絡帳を読む" rel="next">次へ</a>
  <?php endif ?>
</nav>
<?php endif ?>
</section>
<?php endif ?>
