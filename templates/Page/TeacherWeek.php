<?php
/**
 * @var string|null $message
 * @var string $week
 * @var list<array{lessonId: string, lessonDate: string, startTime: string, endTime: string, studentName?: string, applicantName?: string, lessonKind: string, lessonStatus: string, attendance?: string, notebookWritten?: bool}> $lessons
 * @var list<array{slotId: string, lessonDate: string, startTime: string, endTime: string, booked: bool, studentName?: string}> $slots
 * @var list<array{leaveDate: string}> $leaves
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}週のレッスン表 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($week, $lessons, $slots, $leaves)): ?>
<section class="TeacherWeek page-wide">
<h1>週のレッスン表</h1>
<?php $monday = new DateTimeImmutable($week) ?>
<nav class="week-nav" aria-label="週"><a href="/teacher-week?week={{h $monday->modify('-7 days')->format('Y-m-d') }}" class="goTeacherWeek" title="週のレッスン表を見る" rel="prev">前の週</a> <span class="week-label"><time class="week" datetime="{{h $week }}">{{= render('partial/Day', ['date' => $week]) }}</time>からの週</span> <a href="/teacher-week?week={{h $monday->modify('+7 days')->format('Y-m-d') }}" class="goTeacherWeek" title="週のレッスン表を見る" rel="next">次の週</a></nav>
<?php if ($lessons === []): ?>
<p class="message">この週のレッスンはありません。</p>
<?php else: ?>
<?php $days = [] ?>
<?php foreach ($lessons as $lesson) { $days[$lesson['lessonDate']][] = $lesson; } ?>
<?php foreach ($days as $date => $dayLessons): ?>
<section class="week-day">
<h2 class="week-day-head"><time datetime="{{h $date }}">{{= render('partial/Day', ['date' => (string) $date]) }}</time></h2>
<ul class="week-list">
  <?php foreach ($dayLessons as $lesson): ?>
<li class="week-row status-{{h $lesson['lessonStatus'] }}">
<span class="lessonId" hidden>{{h $lesson['lessonId'] }}</span>
<time class="lessonDate visually-hidden" datetime="{{h $lesson['lessonDate'] }}">{{h $lesson['lessonDate'] }}</time>
<p class="time-range"><span class="startTime">{{h $lesson['startTime'] }}</span><span class="endTime">{{h $lesson['endTime'] }}</span></p>
<p class="week-who">
    <?php if (isset($lesson['studentName'])): ?>
<span class="studentName">{{h $lesson['studentName'] }}</span>
    <?php endif ?>
    <?php if (isset($lesson['applicantName'])): ?>
<span class="applicantName">{{h $lesson['applicantName'] }}</span>
    <?php endif ?>
<span class="lessonKind kind-{{h $lesson['lessonKind'] }}">{{= render('partial/Icon', ['icon' => 'kind-' . $lesson['lessonKind']]) }}{{h word('lessonKind', $lesson['lessonKind']) }}</span>
</p>
<p class="item-tags">
<span class="lessonStatus state-{{h $lesson['lessonStatus'] }}">{{= render('partial/Icon', ['icon' => 'state-' . $lesson['lessonStatus']]) }}{{h word('lessonStatus', $lesson['lessonStatus']) }}</span>
    <?php if (isset($lesson['attendance'])): ?>
<span class="attendance state-{{h $lesson['attendance'] }}">{{= render('partial/Icon', ['icon' => 'state-' . $lesson['attendance']]) }}{{h word('attendance', $lesson['attendance']) }}</span>
      <?php if (isset($lesson['notebookWritten'])): ?>
<span class="notebookWritten {{= $lesson['notebookWritten'] ? 'state-done' : 'state-todo' }}">{{= render('partial/Icon', ['icon' => $lesson['notebookWritten'] ? 'state-done' : 'state-todo']) }}{{h $lesson['notebookWritten'] ? '連絡帳あり' : '連絡帳まだ' }}</span>
      <?php endif ?>
    <?php endif ?>
</p>
    <?php if ($this->started($lesson['lessonDate'], $lesson['startTime'])): ?>
<div class="week-actions">
      <?php if (isset($lesson['notebookWritten'])): ?>
<a href="/lesson-note?lessonId={{h $lesson['lessonId'] }}" class="goLessonNote button-link button-link-quiet" title="連絡帳を書く画面を開く">連絡帳を書く画面を開く</a>
      <?php endif ?>
<form method="post" action="/attendance" class="doRecordAttendance form-inline">
{{= csrfField() }}
<input type="hidden" name="lessonId" value="{{h $lesson['lessonId'] }}" class="lessonId">
<label>出欠 <select name="attendance" class="attendance"><option value="present"<?= ($lesson['attendance'] ?? '') === 'present' ? ' selected' : '' ?>>{{h word('attendance', 'present') }}</option><option value="absent"<?= ($lesson['attendance'] ?? '') === 'absent' ? ' selected' : '' ?>>{{h word('attendance', 'absent') }}</option></select></label>
<button type="submit" title="出欠を書く" class="button-quiet">出欠を書く</button></form>
</div>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
</section>
<?php endforeach ?>
<?php endif ?>
<?php if ($slots !== []): ?>
<h2>空き枠</h2>
<ul class="week-list">
  <?php foreach ($slots as $slot): ?>
<li class="week-row">
<span class="slotId" hidden>{{h $slot['slotId'] }}</span>
<p class="week-when"><time class="lessonDate" datetime="{{h $slot['lessonDate'] }}">{{= render('partial/Day', ['date' => $slot['lessonDate']]) }}</time> <span class="time-range"><span class="startTime">{{h $slot['startTime'] }}</span><span class="endTime">{{h $slot['endTime'] }}</span></span></p>
<p class="item-tags"><span class="booked {{= $slot['booked'] ? 'state-done' : 'state-open' }}">{{= render('partial/Icon', ['icon' => $slot['booked'] ? 'state-done' : 'state-open']) }}{{h $slot['booked'] ? '予約あり' : '空き' }}</span>
    <?php if ($slot['booked'] && isset($slot['studentName'])): ?>
<span class="studentName">{{h $slot['studentName'] }}</span>
    <?php endif ?>
</p>
    <?php if (! $slot['booked']): ?>
<form method="post" action="/slot" class="doWithdrawSlot week-actions">
{{= csrfField() }}
<input type="hidden" name="slotId" value="{{h $slot['slotId'] }}" class="slotId">
<button type="submit" title="空き枠を引っ込める" class="button-undo">空き枠を引っ込める</button></form>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($leaves !== []): ?>
<h2>休む日</h2>
<ul class="leave-list">
  <?php foreach ($leaves as $leave): ?>
<li>
<time class="leaveDate" datetime="{{h $leave['leaveDate'] }}">{{= render('partial/Day', ['date' => $leave['leaveDate']]) }}</time>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<div class="tool-panel">
<form method="post" action="/slot" class="doOfferSlot form-inline">
{{= csrfField() }}
<label>日付 <input type="date" name="lessonDate" value="" class="lessonDate" required></label>
<label>開始時刻 <input type="time" name="startTime" value="" class="startTime" required></label>
<button type="submit" title="空き枠を出す">空き枠を出す</button></form>
<form method="post" action="/teacher-leave" class="doRegisterLeave form-inline">
{{= csrfField() }}
<label>講師が休む日 <input type="date" name="leaveDate" value="" class="leaveDate" required></label>
<button type="submit" title="休む日を登録する">休む日を登録する</button></form>
</div>
</section>
<?php endif ?>
