<?php
/**
 * @var string|null $message
 * @var int $page
 * @var int $lastPage
 * @var list<array{lessonId: string, studentName: string, lessonDate: string, notebookBody: string, replyBody?: string}> $notebooks
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}連絡帳と返事 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($page, $lastPage, $notebooks)): ?>
<section class="TeacherNotebooks page-wide">
<h1>連絡帳と返事</h1>
<?php if ($notebooks === []): ?>
<p class="message">連絡帳はまだありません。</p>
<?php else: ?>
<ul class="note-list">
  <?php foreach ($notebooks as $notebook): ?>
<li class="note">
<span class="lessonId" hidden>{{h $notebook['lessonId'] }}</span>
<p class="note-head"><span class="studentName">{{h $notebook['studentName'] }}</span> <time class="lessonDate" datetime="{{h $notebook['lessonDate'] }}">{{= render('partial/Day', ['date' => $notebook['lessonDate']]) }}</time></p>
<p class="notebookBody">{{h $notebook['notebookBody'] }}</p>
    <?php if (isset($notebook['replyBody'])): ?>
<p class="replyBody">{{h $notebook['replyBody'] }}</p>
    <?php else: ?>
<p class="message reply-none">返事なし</p>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
<nav class="pager" aria-label="ページ">
  <?php if ($page > 1): ?>
<a href="/teacher-notebooks?page={{h $page - 1 }}" class="goTeacherNotebooks" title="連絡帳と返事を読む" rel="prev">前へ</a>
  <?php endif ?>
<span class="pager-count"><span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span></span>
  <?php if ($page < $lastPage): ?>
<a href="/teacher-notebooks?page={{h $page + 1 }}" class="goTeacherNotebooks" title="連絡帳と返事を読む" rel="next">次へ</a>
  <?php endif ?>
</nav>
<?php endif ?>
<nav class="page-links"><a href="/teacher-week" class="goTeacherWeek" title="週のレッスン表を見る">週のレッスン表を見る</a></nav>
</section>
<?php endif ?>
