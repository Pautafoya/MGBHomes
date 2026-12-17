<?= view('partials/header', ['nav' => '']) ?>
<main class="wrap not-found">
<h1 class="disp"><?= e(t('Page not found')) ?></h1>
<p><?= e(t('The page you are looking for moved or no longer exists.')) ?></p>
<a class="link" href="<?= e(page()) ?>"><?= e(t('Back to the home page →')) ?></a>
</main>
<?= view('partials/footer') ?>
