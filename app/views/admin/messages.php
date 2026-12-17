<?php /** @var array $messages */ ?>
<header class="top">
<div><h1 class="disp">Messages</h1><p class="sub">Everything sent from the contact and listing forms. A copy is emailed to <?= e(setting('notify_email')) ?>.</p></div>
</header>

<div class="stack">
<?php foreach ($messages as $m): ?>
<article class="card sec message<?= $m['is_read'] ? '' : ' is-new' ?>">
<div class="row"><div><h3><?= e(trim($m['first_name'] . ' ' . $m['last_name'])) ?></h3><p class="sub"><?= e($m['subject']) ?><?= $m['topic'] !== '' ? ' · ' . e($m['topic']) : '' ?> · <?= e(date('M j, Y · g:i a', strtotime($m['created_at'] . ' UTC'))) ?></p></div>
<form method="post" action="<?= e(url("admin/messages/{$m['id']}/delete")) ?>" data-confirm="Delete this message?"><?= csrf_field() ?><button class="btn g d" type="submit">Delete</button></form></div>
<p class="message__body"><?= nl2br(e($m['message'])) ?></p>
<p class="message__reply"><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><?php if ($m['phone'] !== ''): ?> · <a href="<?= e(tel_href($m['phone'])) ?>"><?= e($m['phone']) ?></a><?php endif ?></p>
</article>
<?php endforeach ?>
<?php if (!$messages): ?><div class="card sec"><p class="empty">No messages yet.</p></div><?php endif ?>
</div>
