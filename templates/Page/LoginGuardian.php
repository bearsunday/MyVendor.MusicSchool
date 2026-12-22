{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}ログイン - 音楽教室{{ endBlock() }}
{{= render('partial/LoginForms', ['failed' => 'guardian']) }}
