<?php
/**
 * @var string|null $message
 * @var string|null $failed The role whose login failed: guardian, teacher or office
 */
$failed ??= null;
$demo = getenv('MUSIC_DEMO_LOGIN') === '1';
$roles = [
    ['label' => '保護者', 'class' => 'doLoginGuardian', 'action' => '/login-guardian', 'title' => '保護者としてログインする', 'id' => 'guardian', 'demoId' => '090-1111-2222'],
    ['label' => '講師', 'class' => 'doLoginTeacher', 'action' => '/login-teacher', 'title' => '講師としてログインする', 'id' => 'teacher', 'demoId' => 'tc-01'],
    ['label' => '事務', 'class' => 'doLoginOffice', 'action' => '/login-office', 'title' => '事務としてログインする', 'id' => 'office', 'demoId' => 'office'],
];
?>
<section class="Login page-narrow">
<h1 id="login-title">ログイン</h1>
<?php if (isset($message) && $failed === null): ?>
<p class="message" role="alert">{{h $message }}</p>
<?php endif ?>
<div class="login-switch" role="radiogroup" aria-labelledby="login-title">
<?php foreach ($roles as $role): ?>
<label><input type="radio" name="login-role" id="login-as-{{h $role['id'] }}" class="visually-hidden"{{= $role['id'] === ($failed ?? 'guardian') ? ' checked' : '' }}><span>{{h $role['label'] }}</span></label>
<?php endforeach ?>
</div>
<?php foreach ($roles as $role): ?>
<div class="login-role login-{{h $role['id'] }}" role="group" aria-label="{{h $role['label'] }}">
<?php if (isset($message) && $failed === $role['id']): ?>
<p class="message" role="alert">{{h $message }}</p>
<?php endif ?>
<form method="post" action="{{h $role['action'] }}" class="{{h $role['class'] }} form-stack">
{{= csrfField() }}
<label>ログインID <input type="text" name="loginId" value="{{h $demo ? $role['demoId'] : '' }}" class="loginId" required autocomplete="username" autocapitalize="none" spellcheck="false"></label>
<label>パスワード <input type="password" name="password" value="{{h $demo ? 'music-fake' : '' }}" class="password" required autocomplete="current-password"></label>
<button type="submit" title="{{h $role['title'] }}">{{h $role['title'] }}</button></form>
</div>
<?php endforeach ?>
</section>
