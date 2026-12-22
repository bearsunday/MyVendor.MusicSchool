<?php
/**
 * @var string|null $message
 * @var list<array{studentId: string, studentName: string}> $students
 * @var string $studentId
 * @var string $studentName
 * @var list<array{lessonId: string, lessonDate: string, startTime: string, endTime: string, teacherName: string, lessonKind: string, lessonStatus: string, makeupUntil?: string}> $lessons
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}子どもの予定 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($students, $studentId, $studentName, $lessons)): ?>
<section class="GuardianSchedule page-narrow">
<?php $hasTabs = count($students) > 1 ?>
<?php if ($hasTabs): ?>
<nav class="child-tabs" aria-label="子ども">
  <?php foreach ($students as $student): ?>
  <a href="/guardian-schedule?studentId={{h $student['studentId'] }}" class="goGuardianSchedule" title="子どもの予定を見る"{{= $student['studentId'] === $studentId ? ' aria-current="page"' : '' }}>{{h $student['studentName'] }}</a>
  <?php endforeach ?>
</nav>
<?php endif ?>
<span class="studentId" hidden>{{h $studentId }}</span>
<h1 class="studentName{{= $hasTabs ? ' visually-hidden' : '' }}">{{h $studentName }}</h1>
<?php if ($lessons === []): ?>
<p class="message">予定のレッスンはありません。</p>
<?php else: ?>
<ul class="dated-list">
  <?php foreach ($lessons as $lesson): ?>
<li class="dated-item status-{{h $lesson['lessonStatus'] }}">
<span class="lessonId" hidden>{{h $lesson['lessonId'] }}</span>
<time class="lessonDate day-card" datetime="{{h $lesson['lessonDate'] }}">{{= render('partial/Day', ['date' => $lesson['lessonDate']]) }}</time>
<div class="dated-body">
<p class="time-range"><span class="startTime">{{h $lesson['startTime'] }}</span><span class="endTime">{{h $lesson['endTime'] }}</span></p>
<p class="item-meta"><span class="teacherName">{{h $lesson['teacherName'] }}</span> <span class="lessonKind kind-{{h $lesson['lessonKind'] }}">{{= render('partial/Icon', ['icon' => 'kind-' . $lesson['lessonKind']]) }}{{h word('lessonKind', $lesson['lessonKind']) }}</span></p>
<p class="item-tags"><span class="lessonStatus state-{{h $lesson['lessonStatus'] }}">{{= render('partial/Icon', ['icon' => 'state-' . $lesson['lessonStatus']]) }}{{h word('lessonStatus', $lesson['lessonStatus']) }}</span></p>
    <?php if (isset($lesson['makeupUntil'])): ?>
<p class="item-note">振替の期限 <time class="makeupUntil" datetime="{{h $lesson['makeupUntil'] }}">{{= render('partial/Day', ['date' => $lesson['makeupUntil']]) }}</time></p>
<p class="item-actions"><a href="/makeup-slots?lessonId={{h $lesson['lessonId'] }}" class="goMakeupSlots button-link" title="振替の空き枠を見る">振替の空き枠を見る</a></p>
    <?php elseif ($lesson['lessonStatus'] === 'scheduled' && ! $this->started($lesson['lessonDate'], $lesson['startTime'])): ?>
      <?php if ($lesson['lessonKind'] === 'makeup'): ?>
<form method="post" action="/makeup-booking" class="doCancelMakeup item-actions">
{{= csrfField() }}
<input type="hidden" name="lessonId" value="{{h $lesson['lessonId'] }}" class="lessonId">
<button type="submit" title="振替を取り消す" class="button-undo">振替を取り消す</button></form>
      <?php elseif ($lesson['lessonKind'] === 'regular'): ?>
<form method="post" action="/lesson-absence" class="doReportAbsence item-actions">
{{= csrfField() }}
<input type="hidden" name="lessonId" value="{{h $lesson['lessonId'] }}" class="lessonId">
<button type="submit" title="レッスンを休むと連絡する" class="button-quiet">レッスンを休むと連絡する</button></form>
      <?php endif ?>
    <?php endif ?>
</div>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
</section>
<?php endif ?>
