<?php
/**
 * @var string|null $message
 * @var list<array{studentId: string, studentName: string}> $students
 * @var string $studentId
 * @var string $studentName
 * @var int $page
 * @var int $lastPage
 * @var list<array{paymentMonth: string, paymentState: string, amount?: int, paidDate?: string}> $payments
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}月謝の記録 - 音楽教室{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($students, $studentId, $studentName, $page, $lastPage, $payments)): ?>
<section class="TuitionRecord page-narrow">
<?php $hasTabs = count($students) > 1 ?>
<?php if ($hasTabs): ?>
<nav class="child-tabs" aria-label="子ども">
  <?php foreach ($students as $student): ?>
  <a href="/tuition?studentId={{h $student['studentId'] }}" class="goTuitionRecord" title="月謝の記録を見る"{{= $student['studentId'] === $studentId ? ' aria-current="page"' : '' }}>{{h $student['studentName'] }}</a>
  <?php endforeach ?>
</nav>
<?php endif ?>
<span class="studentId" hidden>{{h $studentId }}</span>
<h1 class="studentName{{= $hasTabs ? ' visually-hidden' : '' }}">{{h $studentName }}</h1>
<ul class="ledger">
  <?php foreach ($payments as $payment): ?>
<?php $monthText = (new DateTimeImmutable($payment['paymentMonth'] . '-01'))->format('Y年n月') ?>
<li class="ledger-row">
<time class="paymentMonth" datetime="{{h $payment['paymentMonth'] }}">{{h $monthText }}</time>
<span class="paymentState state-{{h $payment['paymentState'] }}">{{= render('partial/Icon', ['icon' => 'state-' . $payment['paymentState']]) }}{{h word('paymentState', $payment['paymentState']) }}</span>
    <?php if (isset($payment['amount'], $payment['paidDate'])): ?>
<?php $amountText = number_format($payment['amount']) ?>
<span class="ledger-detail"><span class="amount">{{h $amountText }}円</span> <time class="paidDate" datetime="{{h $payment['paidDate'] }}">{{= render('partial/Day', ['date' => $payment['paidDate']]) }}</time></span>
    <?php endif ?>
</li>
  <?php endforeach ?>
</ul>
<?php if ($lastPage > 1): ?>
<nav class="pager" aria-label="ページ">
  <?php if ($page > 1): ?>
<a href="/tuition?studentId={{h $studentId }}&amp;page={{h $page - 1 }}" class="goTuitionRecord" title="月謝の記録を見る" rel="prev">前へ</a>
  <?php endif ?>
<span class="pager-count"><span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span></span>
  <?php if ($page < $lastPage): ?>
<a href="/tuition?studentId={{h $studentId }}&amp;page={{h $page + 1 }}" class="goTuitionRecord" title="月謝の記録を見る" rel="next">次へ</a>
  <?php endif ?>
</nav>
<?php endif ?>
<nav class="page-links"><a href="/guardian-schedule?studentId={{h $studentId }}" class="goGuardianSchedule" title="子どもの予定を見る">子どもの予定を見る</a></nav>
</section>
<?php endif ?>
