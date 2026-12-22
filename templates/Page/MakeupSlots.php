<?php
/**
 * @var string|null $message
 * @var string $lessonId
 * @var string $studentId
 * @var list<array{slotId: string, lessonDate: string, startTime: string, endTime: string, teacherName: string}> $slots
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}振替の空き枠 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($lessonId, $studentId, $slots)): ?>
<section class="MakeupSlots page-narrow">
<h1>振替の空き枠</h1>
<span class="lessonId" hidden>{{h $lessonId }}</span>
<span class="studentId" hidden>{{h $studentId }}</span>
<?php if ($slots === []): ?>
<p class="message">空いている枠はありません。</p>
<?php else: ?>
<ul class="dated-list">
  <?php foreach ($slots as $slot): ?>
<li class="dated-item">
<span class="slotId" hidden>{{h $slot['slotId'] }}</span>
<time class="lessonDate day-card" datetime="{{h $slot['lessonDate'] }}">{{= render('partial/Day', ['date' => $slot['lessonDate']]) }}</time>
<div class="dated-body">
<p class="time-range"><span class="startTime">{{h $slot['startTime'] }}</span><span class="endTime">{{h $slot['endTime'] }}</span></p>
<p class="item-meta"><span class="teacherName">{{h $slot['teacherName'] }}</span></p>
<form method="post" action="/makeup-bookings" class="doBookMakeup item-actions">
{{= csrfField() }}
<input type="hidden" name="lessonId" value="{{h $lessonId }}" class="lessonId"><input type="hidden" name="slotId" value="{{h $slot['slotId'] }}" class="slotId">
<button type="submit" title="振替を予約する">振替を予約する</button></form>
</div>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<nav class="page-links"><a href="/guardian-schedule?studentId={{h $studentId }}" class="goGuardianSchedule" title="子どもの予定を見る">子どもの予定を見る</a></nav>
</section>
<?php endif ?>
