<?php
/** @var array $p  @var array $photos  @var string $number */
$cover = $photos[0] ?? null;
$gallery = array_slice($photos, 1);
$specs = array_filter(['Construction' => sqft($p['sqft']), 'Lot' => sqft($p['lot_sqft']), 'Bedrooms' => $p['beds'], 'Bathrooms' => $p['baths'], 'Services' => t($p['services'])], 'strlen');
$listed = $p['for_sale'] && $p['sale_status'] !== 'soon';
?>
<div style="position:relative">
<?= view('partials/header', ['nav' => 'projects', 'variant' => 'over']) ?>
<section class="hero ken">
<?= $cover ? photo($cover, '100vw', ['loading' => 'eager']) : '' ?>
<div class="hero__shade"></div>
<div class="hero__text"><div class="wrap">
<div class="eyebrow fade-up"><?= e(implode(' · ', array_filter([t('Project %s', $number), $p['location'], $p['year']]))) ?></div>
<h1 class="disp"><span class="rise"><span><?= e($p['name']) ?></span></span></h1>
</div></div>
</section>
</div>

<main>
<section class="wrap concept">
<a class="back" href="<?= e(page('projects')) ?>"><?= e(t('← Projects')) ?></a>
<?php if (shows($p, 'concept')): ?>
<p class="fade-up"><?= e($p['tagline']) ?> <span><?= e($p['concept']) ?></span></p>
<?php endif ?>
</section>

<?php if (shows($p, 'specs') && $specs): ?>
<section class="wrap specs-band">
<dl class="specs">
<?php foreach ($specs as $label => $value): ?>
<div><dt class="eyebrow"><?= e(t($label)) ?></dt><dd class="disp"><?= e($value) ?></dd></div>
<?php endforeach ?>
</dl>
</section>
<?php endif ?>

<?php if (shows($p, 'gallery') && $gallery): ?>
<section class="gallery" id="gallery" aria-label="<?= e(t('Gallery')) ?>">
<?php foreach (gallery_rows($gallery) as $row): ?>
<div class="gallery__row">
<?php foreach ($row as $item): ?>
<div class="gallery__item reveal" style="--ratio:<?= $item['ratio'] ?>"><?= photo($item, '(max-width: 699px) 100vw, ' . max(25, (int) round(100 / count($row))) . 'vw') ?></div>
<?php endforeach ?>
</div>
<?php endforeach ?>
</section>
<?php endif ?>

<?php if (shows_video($p, 'projects')): ?>
<section class="wrap video"><iframe src="<?= e(video_embed($p['video_url'])) ?>" title="<?= e(t('%s — video tour', $p['name'])) ?>" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe></section>
<?php endif ?>

<section class="wrap page-end">
<?php if ($listed): ?>
<a class="link" href="<?= e(page('homes-for-sale/' . $p['slug'])) ?>"><?= e(t('This home is for sale · See listing →')) ?></a>
<?php else: ?>
<a class="link" href="<?= e(page('projects')) ?>"><?= e(t('← All projects')) ?></a>
<?php endif ?>
</section>
</main>
<?= view('partials/footer') ?>
