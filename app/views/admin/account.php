<?php /** @var array $user */ ?>
<header class="top"><div><h1 class="disp">Account</h1><p class="sub">Your sign-in details.</p></div></header>
<form class="card sec narrow" method="post" action="<?= e(url('admin/account')) ?>">
<?= csrf_field() ?>
<label>Name<input class="in" name="name" value="<?= e($user['name']) ?>" autocomplete="name"></label>
<label>Email<input class="in" type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="username"></label>
<label>New password<input class="in" type="password" name="new_password" minlength="10" autocomplete="new-password"><span class="hint">Leave empty to keep the current one. At least 10 characters.</span></label>
<label>Current password<input class="in" type="password" name="current_password" required autocomplete="current-password"><span class="hint">Needed to confirm any change.</span></label>
<button class="btn p" type="submit">Save</button>
</form>
