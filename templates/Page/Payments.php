{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => $message, 'back' => ['class' => 'goUnpaid', 'href' => '/unpaid', 'label' => '未払いの生徒を見る']]) }}
<?php endif ?>
