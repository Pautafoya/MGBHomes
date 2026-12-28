<?php
/** @var array $p  @var array $photos */
$new = !$p['id'];
$action = url('admin/properties/' . ($new ? 'new' : $p['id']));
$toggle = fn (string $name, bool $on, string $label, string $hint = '') =>
    '<label class="switch"><span><b>' . $label . '</b>' . ($hint ? '<small>' . $hint . '</small>' : '') . '</span><input type="checkbox" name="' . $name . '"' . ($on ? ' checked' : '') . '><i class="tgl"></i></label>';
$field = fn (string $name, string $label, string $attrs = '') =>
    '<label>' . $label . '<input class="in" name="' . $name . '" value="' . e($p[$name]) . '" ' . $attrs . '></label>';
$area = fn (string $name, string $label) =>
    '<label>' . $label . '<textarea class="in" name="' . $name . '" rows="5">' . e($p[$name]) . '</textarea></label>';
$list = fn (string $name, string $label, string $hint) =>
    '<label>' . $label . '<textarea class="in" name="' . $name . '" rows="4" data-chips placeholder="One per line">' . e(implode("\n", $p[$name])) . '</textarea><span class="hint">' . $hint . '</span></label>';
?>
<form method="post" action="<?= e($action) ?>" id="property" data-dirty-guard>
<?= csrf_field() ?>
<header class="top">
<div class="crumbs"><a href="<?= e(url('admin/properties')) ?>">Properties</a> <span>/</span> <b><?= e($new ? 'New property' : $p['name']) ?></b>
<?php if (!$new): ?><span class="pill <?= $p['published'] ? 'live' : 'draft' ?>"><?= $p['published'] ? 'Published' : 'Draft' ?></span><?php endif ?></div>
<div class="top__actions">
<?php if (!$new && $p['published']): ?>
<?php if ($p['in_projects']): ?><a class="btn g" href="<?= e(url('projects/' . $p['slug'])) ?>" target="_blank" rel="noopener">Project page ↗</a><?php endif ?>
<?php if ($p['for_sale']): ?><a class="btn g" href="<?= e(url('homes-for-sale/' . $p['slug'])) ?>" target="_blank" rel="noopener">Listing ↗</a><?php endif ?>
<?php endif ?>
<button class="btn p" type="submit"><?= $new ? 'Create property' : 'Save changes' ?></button>
</div>
</header>

<div class="cols">
<div class="stack">

<section class="card sec"><h3>Basics</h3><p class="sub">Shown as the page title and on the cards.</p>
<div class="g3"><?= $field('name', 'Property name', 'required') ?><?= $field('year', 'Year') ?>
<label>Services<select class="in" name="services"><?php foreach (SERVICES as $s): ?><option<?= $p['services'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach ?></select></label></div>
<div class="g3"><?= $field('city', 'City') ?><?= $field('state', 'State') ?></div>
</section>

<section class="card sec"><h3>Design concept</h3><p class="sub">The first sentence is shown in black, the rest in gray.</p>
<?= $field('tagline', 'First sentence', 'placeholder="Contemporary industrial two-story home."') ?>
<label>Description<textarea class="in" name="concept" rows="5"><?= e($p['concept']) ?></textarea></label>
</section>

<section class="card sec"><h3>Specs</h3><p class="sub">Leave a field empty to hide it on the site.</p>
<div class="g4"><?= $field('sqft', 'Construction (sq ft)') ?><?= $field('lot_sqft', 'Lot (sq ft)') ?><?= $field('beds', 'Bedrooms') ?><?= $field('baths', 'Bathrooms') ?></div>
<?= $list('materials', 'Materials', 'Type one and press Enter.') ?>
</section>

<section class="card sec"><h3>Spanish version <span class="tag">ES</span></h3><p class="sub">Shown when a visitor switches the site to ES. A field left empty shows its English text.</p>
<?= $field('tagline_es', 'First sentence', 'lang="es"') ?>
<?= $area('concept_es', 'Description') ?>
<?= $list('materials_es', 'Materials', 'Same order as in English.') ?>
<div class="sale-only">
<?= $field('views_es', 'Views', 'lang="es"') ?>
<?= $list('highlights_es', 'Highlights', '') ?>
<?= $list('amenities_es', 'Community amenities', '') ?>
</div>
</section>

<section class="card sec" id="photos"><div class="row"><div><h3>Photos</h3><p class="sub">Drag to reorder. The first photo is the cover. Photos are never cropped in the gallery.</p><p class="sub sale-only">For a home for sale you can also mark the photo of its row on the Home page (<b>Home</b>) and the two photos beside the cover on its listing (<b>Listing</b>). Unmarked, the cover and the next two photos are used.</p></div><span class="hint" data-photo-count><?= count($photos) ?> photos</span></div>
<?php if ($new): ?>
<p class="empty">Create the property first, then add its photos here.</p>
<?php else: ?>
<div class="photos" data-photos data-upload="<?= e(url("admin/properties/{$p['id']}/photos")) ?>" data-order="<?= e(url("admin/properties/{$p['id']}/photos/order")) ?>" data-base="<?= e(url('admin/photos')) ?>">
<?php foreach ($photos as $photo): ?>
<figure class="photo<?= $p['pick_feature'] === $photo['id'] ? ' is-feature' : '' ?><?= in_array($photo['id'], $p['pick_mosaic'], true) ? ' is-mosaic' : '' ?>" data-id="<?= $photo['id'] ?>" draggable="true">
<img src="<?= e(image_url('p/' . $p['id'], $photo['file'], 's')) ?>" alt="" loading="lazy" draggable="false">
<button type="button" class="photo__del" aria-label="Delete photo">✕</button>
<input class="photo__alt" value="<?= e($photo['alt']) ?>" placeholder="Describe the photo" aria-label="Photo description">
<div class="photo__picks sale-only"><button type="button" data-pick="feature" title="Use on the Home page row">Home</button><button type="button" data-pick="mosaic" title="Use beside the cover on the listing">Listing</button></div>
</figure>
<?php endforeach ?>
<label class="photo photo--add"><input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden><span>+</span>Drop photos<br><small>or browse</small></label>
</div>
<p class="hint">JPG, PNG or WebP. Large photos are resized for the web automatically, on your computer before they are sent.</p>
<?php endif ?>
</section>

<section class="card sec"><h3>Video tour</h3><p class="sub">Optional. Paste a YouTube or Vimeo link and tick “Video tour” under Page sections.</p>
<?= $field('video_url', 'Video link', 'placeholder="https://www.youtube.com/watch?v=…"') ?>
<label>Show the video on<select class="in" name="video_in"><?php foreach (VIDEO_PLACES as $key => $label): ?><option value="<?= $key ?>"<?= $p['video_in'] === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select><span class="hint">Only matters when the property is both a project and a home for sale.</span></label>
</section>
</div>

<div class="stack">
<section class="card sec"><h3>Visibility</h3>
<?= $toggle('published', (bool) $p['published'], 'Published', 'Visible on the site') ?>
<?= $toggle('in_projects', (bool) $p['in_projects'], 'Show in Projects', 'Has its own project page') ?>
<?= $toggle('featured', (bool) $p['featured'], 'Feature on Home', 'Shows in Our projects') ?>
</section>

<section class="card sec"><h3>Page sections</h3><p class="sub">Tick what this property’s pages show.</p>
<?php foreach (SECTIONS as $key => [$label, $hint]): ?>
<label class="check"><input type="checkbox" name="sections[<?= $key ?>]"<?= $p['sections'][$key] ? ' checked' : '' ?>><span><b><?= $label ?></b><small><?= $hint ?></small></span></label>
<?php endforeach ?>
</section>

<section class="card sec" data-sale><?= $toggle('for_sale', (bool) $p['for_sale'], 'For sale', 'Lists this home on Homes for Sale') ?>
<div class="sale-fields">
<label>Status<select class="in" name="sale_status"><?php foreach (SALE_STATUS as $key => $label): ?><option value="<?= $key ?>"<?= $p['sale_status'] === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select><span class="hint">“Coming soon” lists the home in its own block, below the others.</span></label>
<label class="check soon-only"><input type="checkbox" name="soon_home"<?= $p['soon_home'] ? ' checked' : '' ?>><span><b>Show on Home</b><small>Adds it to a “Coming soon” block on the Home page, below Homes for sale</small></span></label>
<?= $field('price', 'Price (USD)', 'placeholder="e.g. 845,000"') ?>
<label class="check"><input type="checkbox" name="price_on_request"<?= $p['price_on_request'] ? ' checked' : '' ?>><span><b>Show “Price upon request”</b></span></label>
<?= $field('views', 'Views', 'placeholder="Lake, golf course…"') ?>
<?= $list('highlights', 'Highlights', 'Short selling points.') ?>
<?= $list('amenities', 'Community amenities', 'Leave empty for homes outside a community.') ?>
</div>
</section>

<section class="card sec"><h3>Page address</h3>
<label>…/projects/<input class="in" name="slug" value="<?= e($p['slug']) ?>" placeholder="made from the name" pattern="[a-z0-9-]*"></label>
</section>
</div>
</div>
</form>

<?php if (!$new): ?>
<form class="danger" method="post" action="<?= e(url("admin/properties/{$p['id']}/delete")) ?>" data-confirm="Delete <?= e($p['name']) ?> and all of its photos? This cannot be undone.">
<?= csrf_field() ?><button class="btn g d" type="submit">Delete this property</button>
</form>
<?php endif ?>
