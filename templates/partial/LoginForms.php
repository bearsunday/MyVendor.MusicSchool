<?php
/**
 * @var string|null $message
 * @var string|null $failed The role whose login failed: guardian, teacher or office
 */
$failed ??= null;
$demo = getenv('MUSIC_DEMO_LOGIN') === '1';
$roles = [
    ['legend' => '保護者', 'class' => 'doLoginGuardian', 'action' => '/login-guardian', 'title' => '保護者としてログインする', 'id' => 'guardian', 'demoId' => '090-1111-2222'],
    ['legend' => '講師', 'class' => 'doLoginTeacher', 'action' => '/login-teacher', 'title' => '講師としてログインする', 'id' => 'teacher', 'demoId' => 'tc-01'],
    ['legend' => '事務', 'class' => 'doLoginOffice', 'action' => '/login-office', 'title' => '事務としてログインする', 'id' => 'office', 'demoId' => 'office'],
];
?>
<section class="Login page-narrow">
<h1>ログイン</h1>
<?php if (isset($message) && $failed === null): ?>
<p class="message" role="alert">{{h $message }}</p>
<?php endif ?>
<?php foreach ($roles as $role): ?>
<?php $folded = $role['id'] !== 'guardian' ?>
<?php if ($folded): ?>
<details class="login-role login-{{h $role['id'] }}"{{= $failed === $role['id'] ? ' open' : '' }}><summary>{{h $role['legend'] }}</summary>
<?php else: ?>
<fieldset class="login-role login-{{h $role['id'] }}"><legend>{{h $role['legend'] }}</legend>
<?php endif ?>
<?php if (isset($message) && $failed === $role['id']): ?>
<p class="message" role="alert">{{h $message }}</p>
<?php endif ?>
<form method="post" action="{{h $role['action'] }}" class="{{h $role['class'] }} form-stack">
{{= csrfField() }}
<label>ログインID <input type="text" name="loginId" value="{{h $demo ? $role['demoId'] : '' }}" class="loginId" required autocomplete="username" autocapitalize="none" spellcheck="false"></label>
<label>パスワード <input type="password" name="password" value="{{h $demo ? 'music-fake' : '' }}" class="password" required autocomplete="current-password"></label>
<button type="submit" title="{{h $role['title'] }}">{{h $role['title'] }}</button></form>
<?php if ($folded): ?>
</details>
<?php else: ?>
</fieldset>
<?php endif ?>
<?php endforeach ?>
</section>
