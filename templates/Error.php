<?php
/** @var int $code */
$sentence = match ($code) {
    400 => '入力を確認してください。必要な項目を入れ、文字数と形式を守ってください。',
    401 => 'ログインしてください',
    403 => 'この操作はできません',
    404 => 'ページが見つかりません',
    409 => 'この操作は今の状態ではできません',
    default => 'うまくいきませんでした。しばらくしてからもう一度お試しください',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}音楽教室{{ endBlock() }}
{{= render('partial/Message', ['message' => $sentence]) }}
