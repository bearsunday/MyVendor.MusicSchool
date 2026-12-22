<?php
/**
 * @var string|null $message
 * @var list<array{recitalId: string, recitalName: string, recitalAt: string, capacity: int, entryCount: int}> $recitals
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}発表会の管理 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => $message, 'back' => ['class' => 'goOfficeRecitals', 'href' => '/recitals', 'label' => '発表会の一覧を見る']]) }}
<?php elseif (isset($recitals)): ?>
<section class="OfficeRecitals page-wide">
<h1>発表会の管理</h1>
<form method="post" action="/recitals" class="doOpenRecital tool-panel form-grid">
{{= csrfField() }}
<label>発表会の名前 <input type="text" name="recitalName" value="" class="recitalName" required autocomplete="off"></label>
<label>発表会の日付と開始時刻 <input type="datetime-local" name="recitalAt" value="" class="recitalAt" required></label>
<label>定員 <input type="number" name="capacity" value="20" class="capacity" required inputmode="numeric"></label>
<button type="submit" title="発表会を登録する">発表会を登録する</button></form>
<?php if ($recitals === []): ?>
<p class="message">発表会はまだありません。</p>
<?php else: ?>
<ul class="dated-list">
  <?php foreach ($recitals as $recital): ?>
<li class="dated-item">
<span class="recitalId" hidden>{{h $recital['recitalId'] }}</span>
<time class="recitalAt day-card" datetime="{{h $recital['recitalAt'] }}">{{= render('partial/Day', ['date' => $recital['recitalAt']]) }}</time>
<div class="dated-body">
<p class="record-title"><span class="recitalName">{{h $recital['recitalName'] }}</span></p>
<dl class="figures">
<div><dt>申込</dt><dd><span class="entryCount">{{h (string) $recital['entryCount'] }}</span></dd></div>
<div><dt>定員</dt><dd><span class="capacity">{{h (string) $recital['capacity'] }}</span></dd></div>
</dl>
<p class="item-actions"><a href="/recital-entries?recitalId={{h $recital['recitalId'] }}" class="goRecitalEntries button-link button-link-quiet" title="申込と出演順を見る">申込と出演順を見る</a></p>
</div>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<nav class="page-links"><a href="/students" class="goStudentList" title="生徒の一覧を見る">生徒の一覧を見る</a></nav>
</section>
<?php endif ?>
