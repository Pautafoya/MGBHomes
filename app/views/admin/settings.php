<header class="top">
<div><h1 class="disp">Site settings</h1><p class="sub">Contact details and the texts of the pages.</p></div>
<button class="btn p" type="submit" form="settings">Save settings</button>
</header>

<form class="stack" id="settings" method="post" action="<?= e(url('admin/settings')) ?>" enctype="multipart/form-data" data-dirty-guard>
<?= csrf_field() ?>
<?php foreach (SETTING_GROUPS as $group => $fields): ?>
<section class="card sec"><h3><?= e($group) ?></h3>
<div class="fields">
<?php foreach ($fields as $key => [$label, $type, $hint]): ?>
<?php if ($type === 'image'): $image = setting_image($key); ?>
<label class="image-field"><?= e($label) ?>
<span class="image-field__box"><?php if ($image): ?><img src="<?= e(image_url('site', $image['file'], 's')) ?>" alt=""><?php endif ?><span class="btn">Replace photo</span><input type="file" name="<?= $key ?>" accept="image/jpeg,image/png,image/webp" hidden data-preview></span>
<?php if ($hint): ?><span class="hint"><?= e($hint) ?></span><?php endif ?></label>
<?php elseif ($type === 'area'): ?>
<label class="wide"><?= e($label) ?><textarea class="in" name="<?= $key ?>" rows="<?= max(2, min(8, substr_count(setting($key), "\n") + 2)) ?>"><?= e(setting($key)) ?></textarea><?php if ($hint): ?><span class="hint"><?= e($hint) ?></span><?php endif ?></label>
<?php else: ?>
<label><?= e($label) ?><input class="in" name="<?= $key ?>" value="<?= e(setting($key)) ?>"><?php if ($hint): ?><span class="hint"><?= e($hint) ?></span><?php endif ?></label>
<?php endif ?>
<?php endforeach ?>
</div>
</section>
<?php endforeach ?>
</form>
