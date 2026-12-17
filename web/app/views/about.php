<?php
$titleLines = lines(setting('about_title'));
$pairs = fn (string $key) => array_map(fn ($line) => array_map('trim', explode('|', $line, 2)) + ['', ''], lines(setting($key)));
$dot = fn (string $line, bool $last) => $last && str_ends_with($line, '.') ? e(substr($line, 0, -1)) . '<span class="g">.</span>' : e($line);
?>
<?= view('partials/header', ['nav' => 'about']) ?>
<main>
<section class="wrap about-head">
<div>
<div class="eyebrow"><?= e(setting('about_eyebrow')) ?></div>
<h1 class="disp"><?php foreach ($titleLines as $n => $line): ?><span class="rise"><span><?= $dot($line, $n === count($titleLines) - 1) ?></span></span><?php endforeach ?></h1>
</div>
<p class="lead fade-up"><?= e(setting('about_lead')) ?></p>
</section>

<section class="wrap where">
<div class="where__list">
<h2 class="eyebrow"><?= e(t('Where we build')) ?></h2>
<ul><?php foreach (lines(setting('cities')) as $city): ?><li><?= e($city) ?></li><?php endforeach ?></ul>
</div>
<?= picture('site', setting_image('about_image'), t('MGB Custom Homes — architecture detail'), '(max-width: 699px) 100vw, 72vw', ['loading' => 'eager']) ?>
</section>

<section class="wrap philosophy">
<div class="eyebrow"><?= e(t('Design philosophy')) ?></div>
<div>
<p class="disp reveal"><?= e(setting('philosophy_lead')) ?></p>
<p class="lead"><?= e(setting('philosophy_body')) ?></p>
</div>
</section>

<section class="founder">
<div class="wrap founder__in">
<div class="card__media"><?= picture('site', setting_image('founder_image'), t('%s, founder of MGB Homes', setting('founder_name')), '(max-width: 699px) 100vw, 50vw') ?></div>
<div>
<div class="eyebrow"><?= e(setting('founder_eyebrow')) ?></div>
<h2 class="disp"><?= e(setting('founder_name')) ?></h2>
<?php foreach (paragraphs(setting('founder_bio')) as $paragraph): ?>
<p><?= e($paragraph) ?></p>
<?php endforeach ?>
<dl class="stats">
<?php foreach ($pairs('founder_stats') as [$figure, $label]): ?>
<div><dt class="disp"><?= e($figure) ?></dt><dd><?= e($label) ?></dd></div>
<?php endforeach ?>
</dl>
</div>
</div>
</section>

<?php if ($team = team()): ?>
<section class="wrap team">
<div class="rule-head"><h2 class="disp"><?= e(t('Team')) ?></h2></div>
<div class="team__grid">
<?php foreach ($team as $member): ?>
<div>
<div class="card__media"><?= picture('site', $member['photo'], strip_tags(accent($member['name'])), '(max-width: 699px) 100vw, 33vw', ['style' => 'object-position:' . $member['focus']]) ?></div>
<h3 class="disp"><?= accent($member['name']) ?></h3>
<p><?= e($member['role']) ?></p>
</div>
<?php endforeach ?>
</div>
</section>
<?php endif ?>

<section class="process">
<div class="wrap process__in">
<div class="eyebrow"><?= e(t('Design + Build')) ?></div>
<h2 class="disp"><?= e(setting('process_title')) ?></h2>
<ol>
<?php foreach ($pairs('process_steps') as $n => [$step, $text]): ?>
<li><div><b class="disp"><?= sprintf('%02d', $n + 1) ?></b><h3><?= e($step) ?></h3><p><?= e($text) ?></p></div></li>
<?php endforeach ?>
</ol>
</div>
</section>
</main>
<?= view('partials/footer') ?>
