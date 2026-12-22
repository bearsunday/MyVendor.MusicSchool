<?php
/**
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}体験レッスンの受付 - 音楽教室{{ endBlock() }}
<section class="TrialAccepted page-narrow">
<h1>体験レッスンの受付</h1>
<?php if (isset($message)): ?>
<p class="message message-done" role="status">{{h $message }}</p>
<?php endif ?>
<nav class="page-links"><a href="/trial-form" class="goTrialForm" title="体験レッスンの申込を開く">体験レッスンの申込を開く</a></nav>
</section>
