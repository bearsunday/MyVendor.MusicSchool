<?php
/**
 * @var string|null $message
 * @var int $page
 * @var int $lastPage
 * @var list<array{studentId: string, studentName: string, guardianName: string, guardianPhone: string, teacherName?: string, weekday?: string, startTime?: string, enrolledOn: string, withdrawnOn?: string}> $students
 */
$weekdays = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}生徒 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($page, $lastPage, $students)): ?>
<section class="StudentList page-wide">
<h1>生徒</h1>
<form method="post" action="/students" class="doRegisterStudent tool-panel form-grid">
{{= csrfField() }}
<label>生徒の名前 <input type="text" name="studentName" value="" class="studentName" required autocomplete="off"></label>
<label>保護者の名前 <input type="text" name="guardianName" value="" class="guardianName" required autocomplete="off"></label>
<label>保護者の電話番号 <input type="tel" name="guardianPhone" value="" class="guardianPhone" required autocomplete="off" inputmode="tel"></label>
<label>パスワード <input type="text" name="password" value="" class="password" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="password-hint"><small id="password-hint" class="hint">初めての電話番号のときだけ。8 文字以上</small></label>
<button type="submit" title="生徒を登録する">生徒を登録する</button></form>
<?php if ($students === []): ?>
<p class="message">生徒はまだ登録されていません。</p>
<?php else: ?>
<ul class="record-list">
  <?php foreach ($students as $student): ?>
<li class="record{{= isset($student['withdrawnOn']) ? ' is-withdrawn' : '' }}">
<span class="studentId" hidden>{{h $student['studentId'] }}</span>
<div class="record-main">
<p class="record-title"><span class="studentName">{{h $student['studentName'] }}</span></p>
<p class="item-meta"><span class="guardianName">{{h $student['guardianName'] }}</span> <span class="guardianPhone">{{h $student['guardianPhone'] }}</span></p>
<p class="item-meta">
    <?php if (isset($student['teacherName'], $student['weekday'], $student['startTime'])): ?>
<span class="teacherName">{{h $student['teacherName'] }}</span>
<span class="weekday">{{h word('weekday', $student['weekday']) }}</span>
<span class="startTime">{{h $student['startTime'] }}</span>
    <?php endif ?>
<span class="record-date">入会 <time class="enrolledOn" datetime="{{h $student['enrolledOn'] }}">{{= render('partial/Day', ['date' => $student['enrolledOn']]) }}</time></span>
    <?php if (isset($student['withdrawnOn'])): ?>
<span class="record-date state-withdrawn">退会 <time class="withdrawnOn" datetime="{{h $student['withdrawnOn'] }}">{{= render('partial/Day', ['date' => $student['withdrawnOn']]) }}</time></span>
    <?php endif ?>
</p>
</div>
    <?php if (! isset($student['withdrawnOn'])): ?>
<div class="record-actions">
      <?php if (! isset($student['teacherName'])): ?>
<form method="post" action="/student-lesson" class="doAssignLesson form-inline">
{{= csrfField() }}
<input type="hidden" name="studentId" value="{{h $student['studentId'] }}" class="studentId">
<label>講師の番号 <select name="teacherId" class="teacherId"><?php foreach ($this->teachers() as $i => $teacher): ?><option value="{{h $teacher['teacherId'] }}"{{= $i === 0 ? ' selected' : '' }}>{{h $teacher['teacherName'] }}</option><?php endforeach ?></select></label>
<label>曜日 <select name="weekday" class="weekday"><?php foreach ($weekdays as $weekday): ?><option value="{{h $weekday }}"{{= $weekday === 'thu' ? ' selected' : '' }}>{{h word('weekday', $weekday) }}</option><?php endforeach ?></select></label>
<label>開始時刻 <input type="time" name="startTime" value="15:00" class="startTime" required></label>
<button type="submit" title="担当と曜日・時間を決める">担当と曜日・時間を決める</button></form>
      <?php endif ?>
<form method="post" action="/student-withdrawal" class="doStopLessons">
{{= csrfField() }}
<input type="hidden" name="studentId" value="{{h $student['studentId'] }}" class="studentId">
<button type="submit" title="毎週のレッスンを止める" class="button-undo">毎週のレッスンを止める</button></form>
</div>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($lastPage > 1): ?>
<nav class="pager" aria-label="ページ">
  <?php if ($page > 1): ?>
<a href="/students?page={{h (string) ($page - 1) }}" class="goStudentList" title="生徒の一覧を見る" rel="prev">前へ</a>
  <?php endif ?>
<span class="pager-count"><span class="page">{{h (string) $page }}</span> / <span class="lastPage">{{h (string) $lastPage }}</span></span>
  <?php if ($page < $lastPage): ?>
<a href="/students?page={{h (string) ($page + 1) }}" class="goStudentList" title="生徒の一覧を見る" rel="next">次へ</a>
  <?php endif ?>
</nav>
<?php endif ?>
</section>
<?php endif ?>
