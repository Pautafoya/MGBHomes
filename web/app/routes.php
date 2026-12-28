<?php
declare(strict_types=1);

// ── public site ──────────────────────────────────────────────────────────────

route('GET', '/', function () {
    render('home', [
        'title' => t('Custom homes, designed and built as one piece'),
        'nav' => 'home',
        'bodyClass' => 'home',
        'featured' => properties('published = 1 AND in_projects = 1 AND featured = 1'),
        'forSale' => properties("published = 1 AND for_sale = 1 AND sale_status = 'available'"),
        'soon' => array_values(array_filter(properties("published = 1 AND for_sale = 1 AND sale_status = 'soon'"), fn ($p) => $p['soon_home'])),
    ]);
});

route('GET', '/projects', function () {
    render('projects', ['title' => t('Our projects'), 'nav' => 'projects', 'projects' => properties('published = 1 AND in_projects = 1')]);
});

route('GET', '/projects/{slug}', function (string $slug) {
    $p = property_by_slug($slug);
    if (!$p || !$p['published'] || !$p['in_projects']) {
        not_found();
    }
    render('project', [
        'title' => $p['name'],
        'description' => trim($p['tagline'] . ' ' . $p['concept']) ?: null,
        'ogImage' => $p['cover'] ? absolute(image_url('p/' . $p['id'], $p['cover']['file'], 'm', 'jpg')) : null,
        'nav' => 'projects',
        'p' => $p,
        'photos' => photos_of($p['id']),
        'number' => project_number($p),
    ]);
});

route('GET', '/homes-for-sale', function () {
    render('sale-list', [
        'title' => t('Homes for sale'),
        'nav' => 'sale',
        'homes' => properties("published = 1 AND for_sale = 1 AND sale_status != 'soon'"),
        'soon' => properties("published = 1 AND for_sale = 1 AND sale_status = 'soon'"),
    ]);
});

$listing = function (string $slug) {
    $p = property_by_slug($slug);
    if (!$p || !$p['published'] || !$p['for_sale']) {
        not_found();
    }
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $error = receive_message($p);
        if ($error === null) {
            redirect(page("homes-for-sale/$slug?sent=1#ask"), true);
        }
    }
    render('sale', [
        'title' => t('%s — for sale', $p['name']),
        'description' => trim($p['tagline'] . ' ' . $p['concept']) ?: null,
        'ogImage' => $p['cover'] ? absolute(image_url('p/' . $p['id'], $p['cover']['file'], 'm', 'jpg')) : null,
        'nav' => 'sale',
        'p' => $p,
        'photos' => photos_of($p['id']),
        'others' => array_slice(properties("published = 1 AND for_sale = 1 AND sale_status = 'available' AND id != ?", [$p['id']]), 0, 1),
        'sent' => isset($_GET['sent']),
        'error' => $error,
    ]);
};
route('GET', '/homes-for-sale/{slug}', $listing);
route('POST', '/homes-for-sale/{slug}', $listing);

route('GET', '/about', function () {
    render('about', ['title' => t('About'), 'nav' => 'about']);
});

$contact = function () {
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $error = receive_message(null);
        if ($error === null) {
            redirect(page('contact?sent=1#form'), true);
        }
    }
    render('contact', ['title' => t('Contact'), 'nav' => 'contact', 'sent' => isset($_GET['sent']), 'error' => $error]);
};
route('GET', '/contact', $contact);
route('POST', '/contact', $contact);

route('GET', '/sitemap.xml', function () {
    header('Content-Type: application/xml; charset=utf-8');
    $paths = ['', 'projects', 'homes-for-sale', 'about', 'contact'];
    foreach (properties('published = 1') as $p) {
        if ($p['in_projects']) {
            $paths[] = 'projects/' . $p['slug'];
        }
        if ($p['for_sale']) {
            $paths[] = 'homes-for-sale/' . $p['slug'];
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($paths as $path) {
        echo '<url><loc>' . e(absolute_url($path)) . '</loc></url><url><loc>' . e(absolute_url('es/' . $path)) . '</loc></url>';
    }
    echo '</urlset>';
});

route('GET', '/robots.txt', function () {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nSitemap: " . absolute_url('sitemap.xml') . "\n";
});

// ── dashboard ────────────────────────────────────────────────────────────────
if (is_file(APP_DIR . '/admin.php')) {
    require APP_DIR . '/admin.php';
}
