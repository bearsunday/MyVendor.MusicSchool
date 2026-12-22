{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => $message, 'back' => ['class' => 'goTrialRequests', 'href' => '/trial-requests', 'label' => '体験の申込を見る']]) }}
<?php endif ?>
