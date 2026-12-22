<?php
/**
 * @var string|null $message
 * @var list<array{studentId: string, studentName: string}> $students
 * @var string $studentId
 * @var string $studentName
 * @var list<array{recitalId: string, recitalName: string, recitalAt: string, capacity: int, entryCount: int, entries: list<array{studentId: string, studentName: string, applied: bool, performanceOrder?: int}>}> $recitals
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}発表会 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($students, $studentId, $studentName, $recitals)): ?>
<section class="GuardianRecitals page-narrow">
<?php $hasTabs = count($students) > 1 ?>
<?php if ($hasTabs): ?>
<nav class="child-tabs" aria-label="子ども">
  <?php foreach ($students as $student): ?>
  <a href="/guardian-recitals?studentId={{h $student['studentId'] }}" class="goGuardianRecitals" title="発表会を見る"{{= $student['studentId'] === $studentId ? ' aria-current="page"' : '' }}>{{h $student['studentName'] }}</a>
  <?php endforeach ?>
</nav>
<?php endif ?>
<span class="studentId" hidden>{{h $studentId }}</span>
<h1 class="studentName{{= $hasTabs ? ' visually-hidden' : '' }}">{{h $studentName }}</h1>
<?php if ($recitals === []): ?>
<p class="message">受付中の発表会はありません。</p>
<?php else: ?>
<ul class="dated-list">
  <?php foreach ($recitals as $recital): ?>
<li class="dated-item">
<span class="recitalId" hidden>{{h $recital['recitalId'] }}</span>
<time class="recitalAt day-card" datetime="{{h $recital['recitalAt'] }}">{{= render('partial/Day', ['date' => $recital['recitalAt']]) }}</time>
<div class="dated-body">
<h2 class="recitalName">{{h $recital['recitalName'] }}</h2>
<dl class="figures">
<div><dt>申込</dt><dd><span class="entryCount">{{h $recital['entryCount'] }}</span></dd></div>
<div><dt>定員</dt><dd><span class="capacity">{{h $recital['capacity'] }}</span></dd></div>
</dl>
<ul class="entry-list">
    <?php foreach ($recital['entries'] as $entry): ?>
<li class="entry">
<span class="studentId" hidden>{{h $entry['studentId'] }}</span>
<span class="studentName">{{h $entry['studentName'] }}</span>
<span class="applied {{= $entry['applied'] ? 'state-done' : 'state-open' }}">{{= render('partial/Icon', ['icon' => $entry['applied'] ? 'state-done' : 'state-open']) }}{{h $entry['applied'] ? '申込済み' : '未申込' }}</span>
      <?php if (isset($entry['performanceOrder'])): ?>
<span class="entry-order">出演順 <span class="performanceOrder">{{h $entry['performanceOrder'] }}</span></span>
      <?php endif ?>
      <?php if (! $entry['applied']): ?>
<form method="post" action="/recital-entry" class="doApplyRecital item-actions">
{{= csrfField() }}
<input type="hidden" name="recitalId" value="{{h $recital['recitalId'] }}" class="recitalId"><input type="hidden" name="studentId" value="{{h $entry['studentId'] }}" class="studentId">
<button type="submit" title="発表会に申し込む">発表会に申し込む</button></form>
      <?php endif ?>
</li>
    <?php endforeach ?>
</ul>
</div>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
</section>
<?php endif ?>
