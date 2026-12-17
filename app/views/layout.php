<?php
/** @var string $content  @var string $title */
$description ??= t('MGB Custom Homes designs and builds custom homes in the Houston area. One team, from the first sketch to the keys.');
$nav ??= '';
?>
<!doctype html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — MGB Custom Homes</title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="#F5F4F1">
<meta property="og:title" content="<?= e($title) ?> — MGB Custom Homes">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:type" content="website">
<link rel="canonical" href="<?= e(absolute_url((lang() === 'es' ? 'es/' : '') . PAGE_PATH)) ?>">
<link rel="alternate" hreflang="en" href="<?= e(absolute_url(PAGE_PATH)) ?>">
<link rel="alternate" hreflang="es" href="<?= e(absolute_url('es/' . PAGE_PATH)) ?>">
<?php if (!empty($ogImage)): ?>
<meta property="og:image" content="<?= e($ogImage) ?>">
<?php endif ?>
<link rel="icon" href="<?= e(url('assets/img/logo.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,200..700&amp;family=Inter:wght@300;400;500;600&amp;display=swap">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<script type="speculationrules">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":"*/admin*"}},{"not":{"href_matches":"*/uploads/*"}}]},"eagerness":"moderate"}]}</script>
</head>
<body<?= !empty($bodyClass) ? ' class="' . e($bodyClass) . '"' : '' ?>>
<?= view('partials/menu', ['nav' => $nav]) ?>
<?= $content ?>
</body>
</html>
