<?php
/** @var string $mode  'login' | 'setup' | 'forgot' | 'reset' | 'expired'  @var ?string $error  @var ?string $notice */
$setup = $mode === 'setup';
$notice ??= null;
$heading = ['login' => 'Sign in', 'setup' => 'Create the admin account', 'forgot' => 'Forgot your password?', 'reset' => 'Choose a new password', 'expired' => 'This link no longer works'][$mode];
$intro = [
    'login' => 'Site admin for MGB Custom Homes.',
    'setup' => 'This first account manages the site. More people can be added later under Users.',
    'forgot' => 'Write the email of your account and we will send you a link to choose a new password.',
    'reset' => 'At least 10 characters.',
    'expired' => 'Links to reset a password work once and for one hour. Ask for a new one.',
][$mode];
?>
<main class="access">
<img src="<?= e(url('assets/img/logo.png')) ?>" alt="MGB Homes" width="720" height="339">
<form class="card sec" method="post"<?= $mode === 'expired' ? ' action="' . e(url('admin/forgot')) . '"' : '' ?>>
<?= csrf_field() ?>
<h1><?= $heading ?></h1>
<p class="sub"><?= $intro ?></p>
<?php if ($error): ?><p class="notice notice--bad" role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif ?>
<?php if ($setup): ?>
<label>Your name<input class="in" name="name" autocomplete="name" value="<?= e(post('name')) ?>"></label>
<?php endif ?>
<?php if ($mode !== 'reset' && !$notice): ?>
<label>Email<input class="in" type="email" name="email" autocomplete="username" required value="<?= e(post('email')) ?>"></label>
<?php endif ?>
<?php if (in_array($mode, ['login', 'setup', 'reset'], true)): ?>
<label><?= $mode === 'reset' ? 'New password' : 'Password' ?><input class="in" type="password" name="password" autocomplete="<?= $mode === 'login' ? 'current-password' : 'new-password' ?>" required<?= $mode === 'login' ? '' : ' minlength="10"' ?>></label>
<?php endif ?>
<?php if (!$notice): ?>
<button class="btn p" type="submit"><?= ['login' => 'Sign in', 'setup' => 'Create account', 'forgot' => 'Send the link', 'reset' => 'Save and sign in', 'expired' => 'Send a new link'][$mode] ?></button>
<?php endif ?>
</form>
<?php if ($mode === 'login'): ?>
<a class="hint" href="<?= e(url('admin/forgot')) ?>">Forgot your password?</a>
<?php elseif ($mode !== 'setup'): ?>
<a class="hint" href="<?= e(url('admin/login')) ?>">← Back to sign in</a>
<?php endif ?>
<a class="hint" href="<?= e(url()) ?>">← Back to the site</a>
</main>
