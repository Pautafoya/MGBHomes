<?php
/** @var array $homes  @var array $soon */
$available = array_filter($homes, fn ($p) => $p['sale_status'] === 'available');
$places = array_unique(array_map('short_location', $available));
$eyebrow = t(count($available) === 1 ? '%s home available' : '%s homes available', count($available)) . (count($places) === 1 ? ' · ' . reset($places) : '');
$card = function (array $p, string $tag, bool $link) {
    $open = $link ? '<a class="card sale-card" href="' . e(page('homes-for-sale/' . $p['slug'])) . '">' : '<div class="sale-card">';
    ob_start(); ?>
<?= $open ?>
<?php if ($p['cover']): ?>
<div class="card__media"><?= photo($p['cover'], '(max-width: 699px) 100vw, 50vw') ?></div>
<?php else: ?>
<div class="card__media card__media--empty"><?= e(t('Render coming soon')) ?></div>
<?php endif ?>
<div class="sale-card__body">
<div class="flag flag--<?= e($p['sale_status']) ?>"><?= e(t(SALE_STATUS[$p['sale_status']])) ?></div>
<div class="sale-card__title"><<?= $tag ?> class="disp"><?= e($p['name']) ?></<?= $tag ?>><span><?= e(price_label($p)) ?></span></div>
<p class="sale-card__place"><?= e($p['location']) ?></p>
<dl class="sale-card__specs">
<?php foreach (['Built' => sqft($p['sqft']) ?: sqft('—'), 'Lot' => sqft($p['lot_sqft']) ?: sqft('—'), 'Beds' => $p['beds'] ?: '—', 'Baths' => $p['baths'] ?: '—'] as $label => $value): ?>
<div><dt><?= e(t($label)) ?></dt><dd><?= e($value) ?></dd></div>
<?php endforeach ?>
</dl>
<?php if ($p['highlights']): ?>
<p class="sale-card__notes"><?= e(implode(' · ', $p['highlights'])) ?></p>
<?php endif ?>
</div>
<?= $link ? '</a>' : '</div>' ?>
<?php return ob_get_clean();
};
?>
<?= view('partials/header', ['nav' => 'sale']) ?>
<main>
<section class="wrap page-head sale-head">
<div>
<div class="eyebrow"><?= e($eyebrow) ?></div>
<h1 class="disp page-title page-title--md"><span class="rise"><span><?= e(t('Homes for sale')) ?></span></span></h1>
</div>
<p class="lead"><?= e(setting('sale_intro')) ?></p>
</section>

<section class="wrap sale-grid">
<?php foreach ($homes as $p) { echo $card($p, 'h2', true); } ?>
</section>

<?php if ($soon): ?>
<section class="wrap">
<div class="page-head soon-head">
<div>
<div class="eyebrow"><?= e(t('In development')) ?></div>
<h2 class="disp page-title page-title--md"><?= e(t('Coming soon')) ?></h2>
</div>
<p class="lead"><?= e(setting('soon_intro')) ?></p>
</div>
</section>
<section class="wrap sale-grid">
<?php foreach ($soon as $p) { echo $card($p, 'h3', false); } ?>
</section>
<?php endif ?>
</main>
<?= view('partials/footer') ?>
