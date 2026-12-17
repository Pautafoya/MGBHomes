<?php $social = array_filter(['Instagram' => setting('instagram'), 'Facebook' => setting('facebook')]); $n = 0; ?>
<footer class="site-foot">
<div class="wrap site-foot__in">
<div class="foot-address"><?= nl2br(e(setting('address'))) ?></div>
<a class="foot-email" href="<?= e(page('contact')) ?>"><?= str_replace('@', '@<br>', e(setting('email'))) ?></a>
<a class="foot-phone" href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>
<div class="foot-legal">© <?= date('Y') ?> MGB Custom Homes</div>
<?php foreach ($social as $label => $href): ?>
<a class="foot-social foot-social--<?= ++$n ?>" href="<?= e($href) ?>" rel="noopener"><?= $label ?></a>
<?php endforeach ?>
</div>
</footer>
