<?= view('partials/header', ['nav' => '']) ?>
<main class="wrap not-found">
<h1 class="disp">Page not found</h1>
<p>The page you are looking for moved or no longer exists.</p>
<a class="link" href="<?= e(url()) ?>">Back to the home page →</a>
</main>
<?= view('partials/footer') ?>
