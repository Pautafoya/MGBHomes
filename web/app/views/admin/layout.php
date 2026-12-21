<?php
/** @var string $content  @var string $title  @var string $section  @var array $user  @var ?string $flash  @var int $unread */
$nav = ['properties' => 'Properties', 'team' => 'Team', 'settings' => 'Site settings', 'messages' => 'Messages', 'users' => 'Users', 'account' => 'Account'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> — Site admin</title>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,200..700&amp;family=Inter:wght@400;500;600&amp;display=swap">
<link rel="icon" href="<?= e(url('assets/img/logo.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</head>
<body>
<aside class="side">
<a class="side__brand" href="<?= e(url('admin')) ?>"><img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="MGB Homes" width="720" height="339"><span>Site admin</span></a>
<nav>
<?php foreach ($nav as $key => $label): ?>
<a class="nv<?= $section === $key ? ' on' : '' ?>" href="<?= e(url("admin/$key")) ?>"><span class="dot"></span><?= $label ?><?php if ($key === 'messages' && $unread): ?><b class="count"><?= $unread ?></b><?php endif ?></a>
<?php endforeach ?>
</nav>
<div class="side__foot">
<a href="<?= e(url()) ?>" target="_blank" rel="noopener">View live site ↗</a>
<form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?><span><?= e($user['name'] ?: $user['email']) ?></span><button type="submit">Sign out</button></form>
</div>
</aside>
<main class="main">
<?php if ($flash): ?><p class="notice" role="status" data-flash><?= e($flash) ?></p><?php endif ?>
<?= $content ?>
</main>
</body>
</html>
