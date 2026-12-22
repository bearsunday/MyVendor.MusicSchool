<?php
/**
 * @var string|null $message
 * @var int $page
 * @var int $lastPage
 * @var list<array{trialRequestId: string, applicantName: string, applicantPhone: string, applicantNote?: string, assigned: bool, teacherName?: string, lessonDate?: string, startTime?: string}> $requests
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}体験の申込 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($page, $lastPage, $requests)): ?>
<section class="TrialRequests page-wide">
<h1>体験の申込</h1>
<?php if ($requests === []): ?>
<p class="message">体験の申込はありません。</p>
<?php else: ?>
<ul class="record-list">
  <?php foreach ($requests as $request): ?>
<li class="record">
<span class="trialRequestId" hidden>{{h $request['trialRequestId'] }}</span>
<div class="record-main">
<p class="record-title"><span class="applicantName">{{h $request['applicantName'] }}</span> <span class="assigned {{= $request['assigned'] ? 'state-done' : 'state-todo' }}">{{= render('partial/Icon', ['icon' => $request['assigned'] ? 'state-done' : 'state-todo']) }}{{h $request['assigned'] ? '割り当て済み' : '未割り当て' }}</span></p>
<p class="item-meta"><span class="applicantPhone">{{h $request['applicantPhone'] }}</span></p>
    <?php if (isset($request['applicantNote'])): ?>
<p class="applicantNote">{{h $request['applicantNote'] }}</p>
    <?php endif ?>
    <?php if ($request['assigned'] && isset($request['teacherName'], $request['lessonDate'], $request['startTime'])): ?>
<p class="item-meta"><span class="teacherName">{{h $request['teacherName'] }}</span> <time class="lessonDate" datetime="{{h $request['lessonDate'] }}">{{= render('partial/Day', ['date' => $request['lessonDate']]) }}</time> <span class="startTime">{{h $request['startTime'] }}</span></p>
    <?php endif ?>
</div>
    <?php if (! $request['assigned']): ?>
<form method="post" action="/trial-assignment" class="doAssignTrial record-actions form-inline">
{{= csrfField() }}
<input type="hidden" name="trialRequestId" value="{{h $request['trialRequestId'] }}" class="trialRequestId">
<label>講師の番号 <select name="teacherId" class="teacherId"><?php foreach ($this->teachers() as $i => $teacher): ?><option value="{{h $teacher['teacherId'] }}"{{= $i === 0 ? ' selected' : '' }}>{{h $teacher['teacherName'] }}</option><?php endforeach ?></select></label>
<label>日付 <input type="date" name="lessonDate" value="" class="lessonDate" required></label>
<label>開始時刻 <input type="time" name="startTime" value="" class="startTime" required></label>
<button type="submit" title="体験に講師と時間を割り当てる">体験に講師と時間を割り当てる</button></form>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($lastPage > 1): ?>
<nav class="pager" aria-label="ページ">
  <?php if ($page > 1): ?>
<a href="/trial-requests?page={{h (string) ($page - 1) }}" class="goTrialRequests" title="体験の申込を見る" rel="prev">前へ</a>
  <?php endif ?>
<span class="pager-count"><span class="page">{{h (string) $page }}</span> / <span class="lastPage">{{h (string) $lastPage }}</span></span>
  <?php if ($page < $lastPage): ?>
<a href="/trial-requests?page={{h (string) ($page + 1) }}" class="goTrialRequests" title="体験の申込を見る" rel="next">次へ</a>
  <?php endif ?>
</nav>
<?php endif ?>
<nav class="page-links"><a href="/students" class="goStudentList" title="生徒の一覧を見る">生徒の一覧を見る</a></nav>
</section>
<?php endif ?>
