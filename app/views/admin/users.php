<?php /** @var array $users  @var array $user */ ?>
<header class="top">
<div><h1 class="disp">Users</h1><p class="sub">People who can sign in to this dashboard. Every account can edit everything.</p></div>
</header>

<div class="stack">
<div class="card">
<table>
<thead><tr><th>Name</th><th>Email</th><th>Since</th><th></th></tr></thead>
<tbody>
<?php foreach ($users as $u): $me = (int) $u['id'] === (int) $user['id']; ?>
<tr>
<td><b><?= e($u['name'] ?: '—') ?></b><?= $me ? ' <span class="pill live">You</span>' : '' ?></td>
<td><?= e($u['email']) ?></td>
<td><?= e(date('M j, Y', strtotime($u['created_at'] . ' UTC'))) ?></td>
<td class="actions"><?php if (!$me): ?><form method="post" action="<?= e(url("admin/users/{$u['id']}/delete")) ?>" data-confirm="Remove the account of <?= e($u['email']) ?>? They will no longer be able to sign in."><?= csrf_field() ?><button class="btn g d" type="submit">Remove</button></form><?php endif ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>

<form class="card sec narrow" method="post" action="<?= e(url('admin/users/new')) ?>" autocomplete="off">
<?= csrf_field() ?>
<h3>Add a user</h3>
<label>Name<input class="in" name="name" autocomplete="off"></label>
<label>Email<input class="in" type="email" name="email" required autocomplete="off"></label>
<label>Password<input class="in" type="password" name="password" required minlength="10" autocomplete="new-password"><span class="hint">At least 10 characters. Give it to them privately; they can change it under Account.</span></label>
<button class="btn p" type="submit">Create account</button>
</form>

<?php $others = array_filter($users, fn ($u) => (int) $u['id'] !== (int) $user['id']); ?>
<?php if ($others): ?>
<form class="card sec narrow" method="post" action="<?= e(url('admin/users/password')) ?>" autocomplete="off">
<?= csrf_field() ?>
<h3>Reset a password</h3>
<label>User<select class="in" name="id" required>
<option value="">Choose…</option>
<?php foreach ($others as $u): ?>
<option value="<?= (int) $u['id'] ?>"><?= e(($u['name'] ? $u['name'] . ' — ' : '') . $u['email']) ?></option>
<?php endforeach ?>
</select></label>
<label>New password<input class="in" type="password" name="password" required minlength="10" autocomplete="new-password"><span class="hint">At least 10 characters. For someone who forgot theirs: give them the new one privately. To change your own, go to Account.</span></label>
<button class="btn p" type="submit">Save new password</button>
</form>
<?php endif ?>
</div>
