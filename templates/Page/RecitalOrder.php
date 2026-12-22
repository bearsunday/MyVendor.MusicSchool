{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => $message, 'back' => ['class' => 'goOfficeRecitals', 'href' => '/recitals', 'label' => '発表会の一覧を見る']]) }}
<?php endif ?>
