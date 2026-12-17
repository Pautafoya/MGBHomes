<?php
/** @var bool $sent  @var ?string $error */
$title = setting('contact_title');
$titleHtml = str_ends_with($title, '.') ? e(substr($title, 0, -1)) . '<span class="g">.</span>' : e($title);
?>
<?= view('partials/header', ['nav' => 'contact']) ?>
<main>
<section class="wrap contact">
<div class="contact__intro">
<div class="eyebrow">Contact</div>
<h1 class="disp"><span class="rise"><span><?= $titleHtml ?></span></span></h1>
<div class="contact__ways">
<div><div class="eyebrow">Email</div><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div>
<div><div class="eyebrow">Phone</div><a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div>
<?php if (setting('hours') !== ''): ?>
<div><div class="eyebrow">Hours</div><?= e(setting('hours')) ?></div>
<?php endif ?>
</div>
</div>

<div class="contact-form" id="form">
<?php if ($sent): ?>
<div class="thanks">
<div class="eyebrow">Message sent</div>
<h2 class="disp">Thank you.</h2>
<p>We'll get back to you within one business day.</p>
<a class="btn-outline" href="<?= e(url('contact')) ?>">Back to form</a>
</div>
<?php else: ?>
<form method="post" action="<?= e(url('contact')) ?>#form">
<?= view('partials/form-guard') ?>
<div class="contact-form__pair">
<label>First name<input type="text" name="first_name" autocomplete="given-name" required value="<?= e(post('first_name')) ?>"></label>
<label>Last name<input type="text" name="last_name" autocomplete="family-name" value="<?= e(post('last_name')) ?>"></label>
<label>Email<input type="email" name="email" autocomplete="email" required value="<?= e(post('email')) ?>"></label>
<label>Phone<input type="tel" name="phone" autocomplete="tel" value="<?= e(post('phone')) ?>"></label>
</div>
<label>About<select name="topic"><option>Building a custom home</option><option>A home for sale</option><option>Something else</option></select></label>
<label>Message<textarea name="message" rows="5" placeholder="Tell us about your lot, timing or the home you have in mind."><?= e(post('message')) ?></textarea></label>
<?php if ($error): ?><p class="form-note" role="alert"><?= e($error) ?></p><?php endif ?>
<button class="btn" type="submit">Send message</button>
<p class="contact-form__fine">Messages go to <?= e(setting('email')) ?>.</p>
</form>
<?php endif ?>
</div>
</section>

<?php if ($image = setting_image('contact_image')): ?>
<section class="wrap contact-photo"><?= picture('site', $image, 'A home by MGB Custom Homes', '100vw') ?></section>
<?php endif ?>
</main>
<?= view('partials/footer') ?>
