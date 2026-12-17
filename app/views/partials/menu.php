<?php
/** Mobile menu: a native <details>, so it opens without waiting for any script. */
$links = ['home' => ['', 'Home'], 'projects' => ['projects', 'Projects'], 'sale' => ['homes-for-sale', 'Homes for Sale'], 'about' => ['about', 'About'], 'contact' => ['contact', 'Contact']];
$i = 0;
?>
<details class="mnav">
<summary class="mnav__btn" aria-label="<?= e(t('Menu')) ?>"><span class="mnav__open"><?= e(t('Menu')) ?></span><span class="mnav__close"><?= e(t('Close')) ?></span><i aria-hidden="true"></i></summary>
<div class="mnav__panel">
<a class="mnav__logo" href="<?= e(page()) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e(t('MGB Custom Homes — Home')) ?>" width="720" height="339"></a>
<nav class="mnav__links" aria-label="<?= e(t('Site')) ?>">
<?php foreach ($links as $key => [$path, $label]): ?>
<a href="<?= e(page($path)) ?>" style="--i:<?= $i ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><span><?= sprintf('%02d', ++$i) ?></span><?= e(t($label)) ?></a>
<?php endforeach ?>
</nav>
<div class="mnav__contact">
<div><div class="eyebrow"><?= e(t('Call us')) ?></div><a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div>
<div><div class="eyebrow"><?= e(t('Write us')) ?></div><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div>
<div class="mnav__social">
<?php foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $key => $label): if (setting($key) !== ''): ?>
<a href="<?= e(setting($key)) ?>" rel="noopener"><?= $label ?></a>
<?php endif; endforeach ?>
<?= view('partials/lang') ?>
</div>
</div>
</div>
</details>
