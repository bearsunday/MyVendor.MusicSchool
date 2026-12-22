<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#F2F4F8">
  <title>{{ setBlock('title') ~}}音楽教室{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <a href="#main" class="skip-link">本文へ移動</a>
  <header class="site-header">
    <p class="brand" translate="no">音楽教室</p>
    <?php if ($this->signedIn()): ?>
    <form method="post" action="/logout" class="doLogout">
      {{= csrfField() }}
      <button type="submit" title="ログアウトする">ログアウトする</button>
    </form>
    <?php $currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?>
    <nav class="site-nav" aria-label="メニュー">
      <ul class="site-menu">
        <?php foreach ($this->menu() as $link): ?>
        <li><a href="{{h $link['href'] }}" class="{{h $link['class'] }}"{{= $link['href'] === $currentPath ? ' aria-current="page"' : '' }} title="{{h $link['label'] }}">{{= render('partial/Icon', ['icon' => $link['class']]) }}{{h $link['label'] }}</a></li>
        <?php endforeach ?>
      </ul>
    </nav>
    <?php endif ?>
  </header>
  <main id="main" tabindex="-1">
    {{= getContent() }}
  </main>
</body>
</html>
