<?php
/** @var array $p  @var array $photos  @var array $others  @var bool $sent  @var ?string $error */
$facts = array_filter(['Built' => sqft($p['sqft']), 'Lot' => sqft($p['lot_sqft']), 'Bedrooms' => $p['beds'], 'Bathrooms' => $p['baths'], 'Year' => $p['year']], 'strlen');
$isProject = $p['in_projects'] && $p['published'];
$allPhotos = $isProject ? page('projects/' . $p['slug']) . '#gallery' : '#gallery';
$labels = ['concept' => 'The home', 'highlights' => 'Highlights', 'amenities' => 'Community amenities', 'materials' => 'Materials'];
?>
<?= view('partials/header', ['nav' => 'sale']) ?>
<main>
<section class="wrap listing-back"><a class="back" href="<?= e(page('homes-for-sale')) ?>"><?= e(t('← Homes for sale')) ?></a></section>

<section class="wrap listing-head">
<div>
<div class="eyebrow"><span class="status status--<?= e($p['sale_status']) ?>"><?= e(t(SALE_STATUS[$p['sale_status']])) ?></span><?= e($p['location']) ?></div>
<h1 class="disp page-title"><span class="rise"><span><?= e($p['name']) ?></span></span></h1>
</div>
<div class="listing-head__cta">
<?php /* a sold home shows neither a price nor the button to schedule a showing */ ?>
<?php if ($p['sale_status'] !== 'sold'): ?>
<div class="disp listing-head__price"><?= e(price_label($p)) ?></div>
<?php endif ?>
<?php if (shows($p, 'form') && $p['sale_status'] !== 'sold'): ?>
<a class="btn" href="#ask"><?= e(t('Schedule a showing')) ?></a>
<?php endif ?>
</div>
</section>

<?php if ($mosaic = mosaic_photos($p, $photos)): ?>
<section class="wrap mosaic">
<div class="mosaic__main ken"><?= photo($mosaic[0], '(max-width: 699px) 100vw, 66vw', ['loading' => 'eager']) ?></div>
<?php if (count($mosaic) > 2): ?>
<div class="mosaic__side">
<div><?= photo($mosaic[1], '(max-width: 699px) 50vw, 33vw', ['loading' => 'eager']) ?></div>
<a href="<?= e($allPhotos) ?>" data-lightbox><?= photo($mosaic[2], '(max-width: 699px) 50vw, 33vw', ['loading' => 'eager']) ?><span class="mosaic__all"><?= e(t('View all photos')) ?></span></a>
</div>
<?php /* full-screen viewer, opened by "View all photos"; without JavaScript the link goes to the gallery */ ?>
<dialog class="lightbox" tabindex="-1" aria-label="<?= e(t('Photos')) ?>" data-photos="<?= e(json_encode(array_map('photo_source', $photos), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
<figure class="lightbox__stage"><img alt="" decoding="async"></figure>
<p class="lightbox__count" aria-live="polite"></p>
<button class="lightbox__btn lightbox__close" type="button" data-close aria-label="<?= e(t('Close')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button>
<button class="lightbox__btn lightbox__prev" type="button" data-step="-1" aria-label="<?= e(t('Previous photo')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4l-8 8 8 8"/></svg></button>
<button class="lightbox__btn lightbox__next" type="button" data-step="1" aria-label="<?= e(t('Next photo')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4l8 8-8 8"/></svg></button>
</dialog>
<?php endif ?>
</section>
<?php endif ?>

<?php if (shows($p, 'specs') && $facts): ?>
<section class="wrap">
<dl class="listing-facts">
<?php foreach ($facts as $label => $value): ?>
<div><dt class="eyebrow"><?= e(t($label)) ?></dt><dd class="disp"><?= e($value) ?></dd></div>
<?php endforeach ?>
</dl>
</section>
<?php endif ?>

<section class="wrap listing-body">
<div class="listing-body__text">
<?php if (shows($p, 'concept')): ?>
<div class="eyebrow"><?= e(t($labels['concept'])) ?></div>
<p class="listing-body__about"><?= e(trim($p['tagline'] . ' ' . $p['concept'])) ?></p>
<?php endif ?>
<?php foreach (['highlights', 'amenities'] as $list): if (shows($p, $list)): ?>
<div class="eyebrow"><?= e(t($labels[$list])) ?></div>
<ul class="rows">
<?php foreach ($p[$list] as $item): ?>
<li><?= e($item) ?></li>
<?php endforeach ?>
</ul>
<?php endif; endforeach ?>
<?php if (shows($p, 'materials')): ?>
<div class="eyebrow"><?= e(t($labels['materials'])) ?></div>
<p class="listing-body__materials"><?= e(implode(' · ', $p['materials'])) ?></p>
<?php endif ?>
<?php if ($isProject): ?>
<a class="link" href="<?= e(page('projects/' . $p['slug'])) ?>"><?= e(t('See how %s was designed and built →', $p['name'])) ?></a>
<?php endif ?>
</div>

<?php if (shows($p, 'form')): ?>
<div class="ask" id="ask">
<h2 class="disp"><?= e(t('Ask about %s', $p['name'])) ?></h2>
<p class="ask__sub"><?= e(t('Price, showings and details. We reply the same day.')) ?></p>
<?php if ($sent): ?>
<div class="thanks"><div class="disp"><?= e(t('Thank you.')) ?></div><p><?= e(t("We'll get back to you today about %s.", $p['name'])) ?></p></div>
<?php else: ?>
<form method="post" action="<?= e(page('homes-for-sale/' . $p['slug'])) ?>#ask">
<?= view('partials/form-guard') ?>
<div class="ask__pair">
<label><?= e(t('First name')) ?><input type="text" name="first_name" autocomplete="given-name" required value="<?= e(post('first_name')) ?>"></label>
<label><?= e(t('Last name')) ?><input type="text" name="last_name" autocomplete="family-name" value="<?= e(post('last_name')) ?>"></label>
<label><?= e(t('Email')) ?><input type="email" name="email" autocomplete="email" required value="<?= e(post('email')) ?>"></label>
<label><?= e(t('Phone')) ?><input type="tel" name="phone" autocomplete="tel" value="<?= e(post('phone')) ?>"></label>
</div>
<label><?= e(t("I'd like to")) ?><select name="topic"><?php foreach ($p['sale_status'] === 'sold' ? ['Ask a question'] : ['Schedule a showing', 'Know the price', 'Ask a question'] as $topic): ?><option value="<?= e($topic) ?>"><?= e(t($topic)) ?></option><?php endforeach ?></select></label>
<label><?= e(t('Message')) ?><textarea name="message" rows="3"><?= e(post('message', $p['sale_status'] === 'available' ? t("I'm interested in %s.", $p['name']) : '')) ?></textarea></label>
<?php if ($error): ?><p class="form-note" role="alert"><?= e($error) ?></p><?php endif ?>
<button class="btn" type="submit"><?= e(t('Send')) ?></button>
</form>
<?php endif ?>
</div>
<?php endif ?>
</section>

<?php if (!$isProject && shows($p, 'gallery') && count($photos) > 1 && count($photos) !== 3): ?>
<section class="gallery" id="gallery" aria-label="<?= e(t('Gallery')) ?>">
<?php foreach (gallery_rows(array_slice($photos, 1)) as $row): ?>
<div class="gallery__row">
<?php foreach ($row as $item): ?>
<div class="gallery__item reveal" style="--ratio:<?= $item['ratio'] ?>"><?= photo($item, '(max-width: 699px) 100vw, 50vw') ?></div>
<?php endforeach ?>
</div>
<?php endforeach ?>
</section>
<?php endif ?>

<?php if (shows_video($p, 'sale')): ?>
<section class="wrap video"><iframe src="<?= e(video_embed($p['video_url'])) ?>" title="<?= e(t('%s — video tour', $p['name'])) ?>" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe></section>
<?php endif ?>

<?php if (shows($p, 'related')): foreach ($others as $o): ?>
<section class="also">
<div class="wrap also__in">
<div class="also__text">
<div class="eyebrow"><?= e(t('Also for sale')) ?></div>
<h2 class="disp"><?= e($o['name']) ?></h2>
<p><?= e(implode(' · ', array_filter([$o['location'], quick_facts($o, ['beds', 'baths', 'sqft'])]))) ?></p>
<a class="link" href="<?= e(page('homes-for-sale/' . $o['slug'])) ?>"><?= e(t('View home →')) ?></a>
</div>
<a class="card" href="<?= e(page('homes-for-sale/' . $o['slug'])) ?>"><div class="card__media"><?= $o['cover'] ? photo($o['cover'], '(max-width: 699px) 100vw, 58vw') : '' ?></div></a>
</div>
</section>
<?php endforeach; endif ?>
</main>
<?= view('partials/footer') ?>
