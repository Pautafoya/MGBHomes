<?php /** @var string $mode  'login' | 'setup'  @var ?string $error */ $setup = $mode === 'setup'; ?>
<main class="access">
<img src="<?= e(url('assets/img/logo.png')) ?>" alt="MGB Homes" width="720" height="339">
<form class="card sec" method="post">
<?= csrf_field() ?>
<h1><?= $setup ? 'Create the admin account' : 'Sign in' ?></h1>
<p class="sub"><?= $setup ? 'This is the only account that can edit the site. Keep the password somewhere safe.' : 'Site admin for MGB Custom Homes.' ?></p>
<?php if ($error): ?><p class="notice notice--bad" role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($setup): ?>
<label>Your name<input class="in" name="name" autocomplete="name" value="<?= e(post('name')) ?>"></label>
<?php endif ?>
<label>Email<input class="in" type="email" name="email" autocomplete="username" required value="<?= e(post('email')) ?>"></label>
<label>Password<input class="in" type="password" name="password" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" required<?= $setup ? ' minlength="10"' : '' ?>></label>
<button class="btn p" type="submit"><?= $setup ? 'Create account' : 'Sign in' ?></button>
</form>
<a class="hint" href="<?= e(url()) ?>">← Back to the site</a>
</main>
