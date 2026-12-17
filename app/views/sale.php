<?php
/** @var array $p  @var array $photos  @var array $others  @var bool $sent  @var ?string $error */
$facts = array_filter(['Built' => sqft($p['sqft']), 'Lot' => sqft($p['lot_sqft']), 'Bedrooms' => $p['beds'], 'Bathrooms' => $p['baths'], 'Year' => $p['year']], 'strlen');
$isProject = $p['in_projects'] && $p['published'];
$allPhotos = $isProject ? url('projects/' . $p['slug']) . '#gallery' : '#gallery';
$labels = ['concept' => 'The home', 'highlights' => 'Highlights', 'amenities' => 'Community amenities', 'materials' => 'Materials'];
?>
<?= view('partials/header', ['nav' => 'sale']) ?>
<main>
<section class="wrap listing-back"><a class="back" href="<?= e(url('homes-for-sale')) ?>">← Homes for sale</a></section>

<section class="wrap listing-head">
<div>
<div class="eyebrow"><span class="status status--<?= e($p['sale_status']) ?>"><?= e(SALE_STATUS[$p['sale_status']]) ?></span><?= e($p['location']) ?></div>
<h1 class="disp page-title"><span class="rise"><span><?= e($p['name']) ?></span></span></h1>
</div>
<div class="listing-head__cta">
<div class="disp listing-head__price"><?= e(price_label($p)) ?></div>
<?php if (shows($p, 'form')): ?>
<a class="btn" href="#ask">Schedule a showing</a>
<?php endif ?>
</div>
</section>

<?php if ($photos): ?>
<section class="wrap mosaic">
<div class="mosaic__main ken"><?= photo($photos[0], '(max-width: 699px) 100vw, 66vw', ['loading' => 'eager']) ?></div>
<?php if (count($photos) > 2): ?>
<div class="mosaic__side">
<div><?= photo($photos[1], '(max-width: 699px) 50vw, 33vw', ['loading' => 'eager']) ?></div>
<a href="<?= e($allPhotos) ?>"><?= photo($photos[2], '(max-width: 699px) 50vw, 33vw', ['loading' => 'eager']) ?><span class="mosaic__all">View all photos</span></a>
</div>
<?php endif ?>
</section>
<?php endif ?>

<?php if (shows($p, 'specs') && $facts): ?>
<section class="wrap">
<dl class="listing-facts">
<?php foreach ($facts as $label => $value): ?>
<div><dt class="eyebrow"><?= $label ?></dt><dd class="disp"><?= e($value) ?></dd></div>
<?php endforeach ?>
</dl>
</section>
<?php endif ?>

<section class="wrap listing-body">
<div class="listing-body__text">
<?php if (shows($p, 'concept')): ?>
<div class="eyebrow"><?= $labels['concept'] ?></div>
<p class="listing-body__about"><?= e(trim($p['tagline'] . ' ' . $p['concept'])) ?></p>
<?php endif ?>
<?php foreach (['highlights', 'amenities'] as $list): if (shows($p, $list)): ?>
<div class="eyebrow"><?= $labels[$list] ?></div>
<ul class="rows">
<?php foreach ($p[$list] as $item): ?>
<li><?= e($item) ?></li>
<?php endforeach ?>
</ul>
<?php endif; endforeach ?>
<?php if (shows($p, 'materials')): ?>
<div class="eyebrow"><?= $labels['materials'] ?></div>
<p class="listing-body__materials"><?= e(implode(' · ', $p['materials'])) ?></p>
<?php endif ?>
<?php if ($isProject): ?>
<a class="link" href="<?= e(url('projects/' . $p['slug'])) ?>">See how <?= e($p['name']) ?> was designed and built →</a>
<?php endif ?>
</div>

<?php if (shows($p, 'form')): ?>
<div class="ask" id="ask">
<h2 class="disp">Ask about <?= e($p['name']) ?></h2>
<p class="ask__sub">Price, showings and details. We reply the same day.</p>
<?php if ($sent): ?>
<div class="thanks"><div class="disp">Thank you.</div><p>We'll get back to you today about <?= e($p['name']) ?>.</p></div>
<?php else: ?>
<form method="post" action="<?= e(url('homes-for-sale/' . $p['slug'])) ?>#ask">
<?= view('partials/form-guard') ?>
<div class="ask__pair">
<label>First name<input type="text" name="first_name" autocomplete="given-name" required value="<?= e(post('first_name')) ?>"></label>
<label>Last name<input type="text" name="last_name" autocomplete="family-name" value="<?= e(post('last_name')) ?>"></label>
<label>Email<input type="email" name="email" autocomplete="email" required value="<?= e(post('email')) ?>"></label>
<label>Phone<input type="tel" name="phone" autocomplete="tel" value="<?= e(post('phone')) ?>"></label>
</div>
<label>I'd like to<select name="topic"><option>Schedule a showing</option><option>Know the price</option><option>Ask a question</option></select></label>
<label>Message<textarea name="message" rows="3"><?= e(post('message', "I'm interested in {$p['name']}.")) ?></textarea></label>
<?php if ($error): ?><p class="form-note" role="alert"><?= e($error) ?></p><?php endif ?>
<button class="btn" type="submit">Send</button>
</form>
<?php endif ?>
</div>
<?php endif ?>
</section>

<?php if (!$isProject && shows($p, 'gallery') && count($photos) > 1 && count($photos) !== 3): ?>
<section class="gallery" id="gallery" aria-label="Gallery">
<?php foreach (gallery_rows(array_slice($photos, 1)) as $row): ?>
<div class="gallery__row">
<?php foreach ($row as $item): ?>
<div class="gallery__item reveal" style="--ratio:<?= $item['ratio'] ?>"><?= photo($item, '(max-width: 699px) 100vw, 50vw') ?></div>
<?php endforeach ?>
</div>
<?php endforeach ?>
</section>
<?php endif ?>

<?php if (shows($p, 'related')): foreach ($others as $o): ?>
<section class="also">
<div class="wrap also__in">
<div class="also__text">
<div class="eyebrow">Also for sale</div>
<h2 class="disp"><?= e($o['name']) ?></h2>
<p><?= e(implode(' · ', array_filter([$o['location'], quick_facts($o, ['beds', 'baths', 'sqft'])]))) ?></p>
<a class="link" href="<?= e(url('homes-for-sale/' . $o['slug'])) ?>">View home →</a>
</div>
<a class="card" href="<?= e(url('homes-for-sale/' . $o['slug'])) ?>"><div class="card__media"><?= $o['cover'] ? photo($o['cover'], '(max-width: 699px) 100vw, 58vw') : '' ?></div></a>
</div>
</section>
<?php endforeach; endif ?>
</main>
<?= view('partials/footer') ?>
