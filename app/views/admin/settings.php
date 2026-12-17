<header class="top">
<div><h1 class="disp">Site settings</h1><p class="sub">Contact details and the texts of the pages. Fields marked <span class="tag">ES</span> are the Spanish version; left empty, the English text is shown.</p></div>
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
<?php else: foreach (in_array($key, TRANSLATED_SETTINGS, true) ? [$key => '', $key . '_es' => 'ES'] : [$key => ''] as $name => $tag): ?>
<?php if ($type === 'area'): ?>
<label class="wide"><?= e($label) ?><?= $tag ? ' <span class="tag">ES</span>' : '' ?><textarea class="in" name="<?= $name ?>" rows="<?= max(2, min(8, substr_count(setting($name), "\n") + 2)) ?>"><?= e(setting($name)) ?></textarea><?php if ($hint && !$tag): ?><span class="hint"><?= e($hint) ?></span><?php endif ?></label>
<?php else: ?>
<label><?= e($label) ?><?= $tag ? ' <span class="tag">ES</span>' : '' ?><input class="in" name="<?= $name ?>" value="<?= e(setting($name)) ?>"><?php if ($hint && !$tag): ?><span class="hint"><?= e($hint) ?></span><?php endif ?></label>
<?php endif ?>
<?php endforeach; endif ?>
<?php endforeach ?>
</div>
</section>
<?php endforeach ?>
</form>
