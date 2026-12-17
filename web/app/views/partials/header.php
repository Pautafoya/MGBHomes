<?php
/** @var string $nav  active section · @var string $variant  '' | 'over' (white, on a photograph) | 'bare' (home: no logo) */
$variant ??= '';
$links = ['projects' => ['projects', 'Projects'], 'sale' => ['homes-for-sale', 'Homes for Sale'], 'about' => ['about', 'About'], 'contact' => ['contact', 'Contact']];
?>
<header class="site-head<?= $variant === 'over' ? ' site-head--over' : '' ?>">
<div class="wrap site-head__in">
<?php if ($variant !== 'bare'): ?>
<a class="site-head__logo" href="<?= e(page()) ?>" aria-label="<?= e(t('MGB Homes by Luis Martinez Gallardo — Home')) ?>">
<img class="logo-dark" src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="720" height="339">
<?php if ($variant === 'over'): ?>
<img class="logo-white" src="<?= e(url('assets/img/logo-white.png')) ?>" alt="" width="720" height="339">
<?php endif ?>
</a>
<?php endif ?>
<nav class="site-nav" aria-label="<?= e(t('Main')) ?>">
<?php foreach ($links as $key => [$path, $label]): ?>
<a href="<?= e(page($path)) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a>
<?php endforeach ?>
<?= view('partials/lang') ?>
</nav>
</div>
</header>
