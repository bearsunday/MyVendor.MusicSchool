<?php
/**
 * @var string|null $message
 * @var string $recitalId
 * @var string $recitalName
 * @var list<array{studentId: string, studentName: string, performanceOrder?: int}> $entries
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}発表会の申込と出演順 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => $message, 'back' => ['class' => 'goOfficeRecitals', 'href' => '/recitals', 'label' => '発表会の一覧を見る']]) }}
<?php elseif (isset($recitalId, $recitalName, $entries)): ?>
<section class="RecitalEntries page-wide">
<h1>発表会の申込と出演順</h1>
<span class="recitalId" hidden>{{h $recitalId }}</span>
<h2 class="recitalName">{{h $recitalName }}</h2>
<?php if ($entries === []): ?>
<p class="message">申込はまだありません。</p>
<?php else: ?>
<form method="post" action="/recital-order" class="doOrderRecital">
{{= csrfField() }}
<input type="hidden" name="recitalId" value="{{h $recitalId }}" class="recitalId">
<ul class="record-list">
  <?php foreach ($entries as $entry): ?>
<li class="record">
<span class="studentId" hidden>{{h $entry['studentId'] }}</span>
<div class="record-main">
<p class="record-title"><span class="order-mark"><span class="performanceOrder">{{h isset($entry['performanceOrder']) ? (string) $entry['performanceOrder'] : '' }}</span></span> <span class="studentName">{{h $entry['studentName'] }}</span></p>
</div>
<label class="record-actions">出演順 <input type="number" name="performanceOrder[{{h $entry['studentId'] }}]" value="{{h isset($entry['performanceOrder']) ? (string) $entry['performanceOrder'] : '' }}" class="performanceOrder" min="1" inputmode="numeric"></label>
</li>
  <?php endforeach ?>
</ul>
<button type="submit" title="出演順を決める">出演順を決める</button></form>
<?php endif ?>
<nav class="page-links"><a href="/recitals" class="goOfficeRecitals" title="発表会の一覧を見る">発表会の一覧を見る</a></nav>
</section>
<?php endif ?>
