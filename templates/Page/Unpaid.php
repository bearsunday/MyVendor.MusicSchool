<?php
/**
 * @var string|null $message
 * @var string $month
 * @var int $page
 * @var int $lastPage
 * @var list<array{studentId: string, studentName: string, guardianName: string, guardianPhone: string}> $students
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}未払いの生徒 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($month, $page, $lastPage, $students)): ?>
<section class="Unpaid page-wide">
<h1>未払いの生徒</h1>
<form method="get" action="/unpaid" class="goUnpaid form-inline filter-bar">
<label>月 <input type="month" name="month" value="{{h $month }}" class="month"></label>
<button type="submit" title="未払いの生徒を見る" class="button-quiet">表示</button></form>
<?php if ($students === []): ?>
<p class="message">未払いの生徒はいません。</p>
<?php else: ?>
<ul class="record-list">
  <?php foreach ($students as $student): ?>
<li class="record">
<span class="studentId" hidden>{{h $student['studentId'] }}</span>
<div class="record-main">
<p class="record-title"><span class="studentName">{{h $student['studentName'] }}</span></p>
<p class="item-meta"><span class="guardianName">{{h $student['guardianName'] }}</span> <span class="guardianPhone">{{h $student['guardianPhone'] }}</span></p>
</div>
<form method="post" action="/payments" class="doRecordPayment record-actions form-inline">
{{= csrfField() }}
<input type="hidden" name="studentId" value="{{h $student['studentId'] }}" class="studentId"><input type="hidden" name="paymentMonth" value="{{h $month }}" class="paymentMonth">
<label>金額 <input type="number" name="amount" value="8000" class="amount" required inputmode="numeric" autocomplete="off"></label>
<label>入金日 <input type="date" name="paidDate" value="{{h today() }}" class="paidDate" required></label>
<button type="submit" title="入金を記録する">入金を記録する</button></form>
</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($lastPage > 1): ?>
<nav class="pager" aria-label="ページ">
  <?php if ($page > 1): ?>
<a href="/unpaid?month={{h $month }}&amp;page={{h (string) ($page - 1) }}" class="goUnpaid" title="未払いの生徒を見る" rel="prev">前へ</a>
  <?php endif ?>
<span class="pager-count"><span class="page">{{h (string) $page }}</span> / <span class="lastPage">{{h (string) $lastPage }}</span></span>
  <?php if ($page < $lastPage): ?>
<a href="/unpaid?month={{h $month }}&amp;page={{h (string) ($page + 1) }}" class="goUnpaid" title="未払いの生徒を見る" rel="next">次へ</a>
  <?php endif ?>
</nav>
<?php endif ?>
<nav class="page-links"><a href="/students" class="goStudentList" title="生徒の一覧を見る">生徒の一覧を見る</a></nav>
</section>
<?php endif ?>
