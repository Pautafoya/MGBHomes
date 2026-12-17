<?php /** @var array $projects */ ?>
<?= view('partials/header', ['nav' => 'projects']) ?>
<main>
<section class="wrap page-head">
<div>
<div class="eyebrow"><?= e(t('Portfolio')) ?></div>
<h1 class="disp page-title"><span class="rise"><span><?= e(t('Our projects')) ?></span></span></h1>
</div>
<p class="lead fade-up"><?= e(setting('projects_intro')) ?></p>
</section>

<section class="wrap project-list">
<div class="project-list__grid">
<?php foreach ($projects as $n => $p): ?>
<a class="card" href="<?= e(page('projects/' . $p['slug'])) ?>">
<div class="card__media"><?= $p['cover'] ? photo($p['cover'], '(max-width: 699px) 100vw, 50vw', $n < 2 ? ['loading' => 'eager'] : []) : '' ?></div>
<h2 class="disp"><?= e($p['name']) ?></h2>
<div class="project-list__meta"><span><?= e(quick_facts($p)) ?></span><span><?= e(implode(' · ', array_filter([short_location($p), $p['year']]))) ?></span></div>
</a>
<?php endforeach ?>
</div>
</section>
</main>
<?= view('partials/footer') ?>
