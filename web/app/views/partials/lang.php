<?php /** Language switch: the current language in bold, the other one a link to the same page. */ ?>
<span class="lang" role="group" aria-label="<?= e(t('Language')) ?>">
<?php foreach (['en' => 'EN', 'es' => 'ES'] as $code => $label): ?>
<?= $code === 'es' ? '/ ' : '' ?><?php if ($code === lang()): ?><b aria-current="true"><?= $label ?></b><?php else: ?><a href="<?= e(page(PAGE_PATH, $code)) ?>" hreflang="<?= $code ?>" lang="<?= $code ?>"><?= $label ?></a><?php endif ?>

<?php endforeach ?>
</span>
