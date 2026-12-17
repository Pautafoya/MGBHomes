<?php
/** @var array $team */
$form = function (?array $m) {
    $action = url('admin/team/' . ($m['id'] ?? 'new'));
    ob_start(); ?>
<form class="member" method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
<?= csrf_field() ?>
<label class="member__photo"><?php if (!empty($m['photo'])): ?><img src="<?= e(image_url('site', $m['photo']['file'], 's')) ?>" alt="" style="object-position:<?= e($m['focus']) ?>"><?php else: ?><span>+ Photo</span><?php endif ?><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden data-preview></label>
<div class="member__fields">
<label>Name<input class="in" name="name" value="<?= e($m['name'] ?? '') ?>" required placeholder="Luis *M*artinez Gallardo"></label>
<div class="pair"><label>Role<input class="in" name="role" value="<?= e($m['role'] ?? '') ?>" placeholder="Lead designer · Lead builder"></label>
<label>Role <span class="tag">ES</span><input class="in" name="role_es" lang="es" value="<?= e($m['role_es'] ?? '') ?>" placeholder="Diseñador principal"></label></div>
<label>Photo focus<input class="in" name="focus" value="<?= e($m['focus'] ?? '50% 30%') ?>" pattern="\d{1,3}% \d{1,3}%"><span class="hint">Horizontal and vertical point kept in view, e.g. 50% 30%.</span></label>
</div>
<div class="member__actions"><button class="btn<?= $m ? '' : ' p' ?>" type="submit"><?= $m ? 'Save' : 'Add member' ?></button></div>
</form>
<?php return ob_get_clean();
};
?>
<header class="top">
<div><h1 class="disp">Team</h1><p class="sub">Shown on the About page. Put one letter between asterisks to color it green: Luis *M*artinez. Drag to reorder.</p></div>
</header>

<div class="stack" data-sortable="<?= e(url('admin/team/order')) ?>">
<?php foreach ($team as $m): ?>
<div class="card sec member-card" data-id="<?= $m['id'] ?>" draggable="true">
<span class="handle" title="Drag to reorder">⋮⋮</span>
<?= $form($m) ?>
<form method="post" action="<?= e(url("admin/team/{$m['id']}/delete")) ?>" data-confirm="Remove <?= e(strip_tags(accent($m['name']))) ?> from the team?"><?= csrf_field() ?><button class="btn g d" type="submit">Remove</button></form>
</div>
<?php endforeach ?>
</div>

<div class="card sec member-card"><h3>Add a team member</h3><?= $form(null) ?></div>
