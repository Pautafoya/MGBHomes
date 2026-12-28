<?php
/** @var array $featured  @var array $forSale  @var array $soon */
$i = 0;
$words = fn (string $text) => implode(' ', array_map(function ($word) use (&$i) {
    return '<span class="w" style="--i:' . $i++ . '">' . e($word) . '</span>';
}, preg_split('/\s+/', trim($text)) ?: []));
// the last full stop of the opening is the green one
$accent = rtrim(setting('home_opening_accent'), '.');
?>
<div class="intro" aria-hidden="true">
<i style="--k:0;--fx:.0007;--fw:.3764;--sx:0%;--sw:39.16%;background:#3A3A3C"></i>
<i style="--k:1;--fx:.3771;--fw:.3104;--sx:39.16%;--sw:32.3%;background:#6D6E71"></i>
<i style="--k:2;--fx:.6875;--fw:.2743;--sx:71.46%;--sw:28.54%;background:#A7A9AC"></i>
</div>

<div class="cover-track">
<div class="cover">
<?= view('partials/header', ['nav' => 'home', 'variant' => 'bare']) ?>
<h1 class="cover__logo"><button type="button" data-replay aria-label="<?= e(t('MGB Homes by Luis Martinez Gallardo. Replay the intro')) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="720" height="339"></button></h1>
<p class="disp cover__say"><?= $words(setting('home_opening')) ?>
<?php if ($accent !== ''): ?>
<span class="accent"><?= $words($accent) ?><span class="g">.</span></span>
<?php endif ?>
</p>
<a class="cover__cue" href="#projects" aria-label="<?= e(t('Scroll to projects')) ?>"><span><i></i></span></a>
</div>
<span class="cover-anchor" id="projects"></span>
</div>

<div class="cover-next">
<section class="wrap home-projects">
<div class="rule-head late"><h2 class="disp"><?= e(t('Our projects')) ?></h2></div>
<div class="feature-grid late">
<?php foreach ($featured as $n => $p): ?>
<a class="card" href="<?= e(page('projects/' . $p['slug'])) ?>">
<div class="card__media"><?= $p['cover'] ? photo($p['cover'], '(max-width: 699px) 100vw, 58vw', $n < 2 ? ['loading' => 'eager'] : []) : '' ?></div>
<div class="card__cap"><span><b><?= sprintf('%02d', $n + 1) ?> — <?= e($p['name']) ?></b></span><span><?= e(implode(' · ', array_filter([short_location($p), $p['year']]))) ?></span></div>
</a>
<?php endforeach ?>
</div>
</section>

<?php foreach (['Homes for sale' => $forSale, 'Coming soon' => $soon] as $heading => $homes): if ($homes): ?>
<section class="wrap home-sale">
<div class="rule-head"><h2 class="disp"><?= e(t($heading)) ?></h2></div>
<?php foreach ($homes as $p): ?>
<a class="card listing-row" href="<?= e(page('homes-for-sale/' . $p['slug'])) ?>">
<?php if ($feature = feature_photo($p)): ?>
<div class="card__media"><?= photo($feature, '(max-width: 699px) 100vw, 66vw') ?></div>
<?php else: ?>
<div class="card__media card__media--empty"><?= e(t('Render coming soon')) ?></div>
<?php endif ?>
<div class="listing-row__info">
<div class="flag flag--<?= e($p['sale_status']) ?>"><?= e(t(SALE_STATUS[$p['sale_status']])) ?></div>
<h3 class="disp"><?= e($p['name']) ?></h3>
<div class="listing-row__place"><?= e($p['location']) ?></div>
<dl class="facts">
<?php foreach (['Bedrooms' => $p['beds'], 'Bathrooms' => $p['baths'], 'Built' => sqft($p['sqft']), 'Lot' => sqft($p['lot_sqft']), 'Views' => $p['views'], 'Price' => $p['sale_status'] === 'sold' ? '' : ($p['price_on_request'] || $p['price'] === '' ? t('Upon request') : price_label($p))] as $label => $value): if ($value !== ''): ?>
<div><dt><?= e(t($label)) ?></dt><dd><?= e($value) ?></dd></div>
<?php endif; endforeach ?>
</dl>
</div>
</a>
<?php endforeach ?>
</section>
<?php endif; endforeach ?>

<?= view('partials/footer') ?>
</div>
