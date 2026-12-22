<?php
/**
 * @var string|null $message
 * @var string|null $lessonId
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
  <?php if (isset($lessonId)): ?>
<p class="notice-next"><a href="/makeup-slots?lessonId={{h $lessonId }}" class="goMakeupSlots button-link" title="振替の空き枠を見る">振替の空き枠を見る</a></p>
  <?php endif ?>
<?php endif ?>
