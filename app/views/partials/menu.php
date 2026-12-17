<?php
/** Mobile menu: a native <details>, so it opens without waiting for any script. */
$links = ['home' => ['', 'Home'], 'projects' => ['projects', 'Projects'], 'sale' => ['homes-for-sale', 'Homes for Sale'], 'about' => ['about', 'About'], 'contact' => ['contact', 'Contact']];
$i = 0;
?>
<details class="mnav">
<summary class="mnav__btn" aria-label="Menu"><span class="mnav__open">Menu</span><span class="mnav__close">Close</span><i aria-hidden="true"></i></summary>
<div class="mnav__panel">
<a class="mnav__logo" href="<?= e(url()) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="MGB Custom Homes — Home" width="720" height="339"></a>
<nav class="mnav__links" aria-label="Site">
<?php foreach ($links as $key => [$path, $label]): ?>
<a href="<?= e(url($path)) ?>" style="--i:<?= $i ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><span><?= sprintf('%02d', ++$i) ?></span><?= e($label) ?></a>
<?php endforeach ?>
</nav>
<div class="mnav__contact">
<div><div class="eyebrow">Call us</div><a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div>
<div><div class="eyebrow">Write us</div><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div>
<div class="mnav__social">
<?php foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $key => $label): if (setting($key) !== ''): ?>
<a href="<?= e(setting($key)) ?>" rel="noopener"><?= $label ?></a>
<?php endif; endforeach ?>
</div>
</div>
</div>
</details>
