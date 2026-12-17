<?php
declare(strict_types=1);

/**
 * Development tool, not deployed: turns the approved static mockups into the site's
 * starting content. Reads the *.dc.html pages and assets/, writes optimized photos to
 * web/uploads/ and the data to web/app/seed.json.
 *
 *   php tools/import.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
$repo = dirname(__DIR__);
define('ROOT_DIR', $repo . '/web');
const APP_DIR = ROOT_DIR . '/app';
const UPLOAD_DIR = ROOT_DIR . '/uploads';
function url(string $p = ''): string { return '/' . $p; }
function e(mixed $v): string { return (string) $v; }
require APP_DIR . '/lib/images.php';

foreach (glob(UPLOAD_DIR . '/{p/*,site}', GLOB_BRACE) ?: [] as $dir) {
    array_map('unlink', glob("$dir/*") ?: []);
    rmdir($dir);
}
$text = fn (string $html) => trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$store = function (string $asset, string $dir) use ($repo): array {
    echo "  $asset\n";
    return image_store("$repo/$asset", $dir);
};

// what the mockups do not carry on the project page
$extra = [
    'ProjectVailII' => ['slug' => 'vail-ii', 'for_sale' => 1, 'views' => 'Lake',
        'highlights' => ['Lake views', 'Front and back garage doors', '2 lofts', 'Side patio'],
        'materials' => ['Limestone stucco', 'Carbon steel', 'Fiber-cement siding']],
    'ProjectBentwater' => ['slug' => 'bentwater', 'for_sale' => 1, 'views' => 'Golf course',
        'highlights' => ['Golf course views', 'Garage loft', 'Wooden deck back patio'],
        'materials' => ['White polished concrete stucco', 'Carbon steel', 'Fiber-cement siding']],
    'ProjectWoodHarbour' => ['slug' => 'wood-harbour'],
    'ProjectVail' => ['slug' => 'vail'],
];
$amenities = ['Golf course', 'Tennis courts', 'Gym', 'Pool', 'Restaurants', 'Marina'];

$properties = [];
foreach ($extra as $page => $more) {
    $html = file_get_contents("$repo/$page.dc.html");
    $id = count($properties) + 1;
    echo "$page\n";

    preg_match('~<h1[^>]*>(.*?)</h1>~s', $html, $m);
    $name = $text($m[1]);
    preg_match('~Project \d+ · ([^·<]+) · (\d{4})~u', $html, $m);
    [$city, $state] = array_map('trim', explode(',', $m[1]) + ['', '']);
    $year = $m[2];
    preg_match('~<p class="[^"]*fx-in[^"]*"[^>]*>(.*?)<span[^>]*>(.*?)</span></p>~s', $html, $m);
    [$tagline, $concept] = [$text($m[1]), $text($m[2])];
    preg_match_all('~<div class="eyebrow"[^>]*>([^<]+)</div><div class="disp[^"]*"[^>]*>([^<]+)</div>~', $html, $specs, PREG_SET_ORDER);
    $spec = [];
    foreach ($specs as $s) {
        $spec[$s[1]] = $text($s[2]);
    }
    $strip = fn (?string $v) => trim(str_replace('sq ft', '', (string) $v));

    $photos = [];
    preg_match('~<section[^>]*r-hero[^>]*>\s*<img src="([^"]+)" alt="([^"]*)"~', $html, $hero);
    $photos[] = $store($hero[1], "p/$id") + ['alt' => $text($hero[2])];
    preg_match_all('~<img loading="lazy" src="(assets/gallery/[^"]+)" alt="([^"]*)"~', $html, $gallery, PREG_SET_ORDER);
    foreach ($gallery as $g) {
        $photos[] = $store($g[1], "p/$id") + ['alt' => $text($g[2])];
    }

    $sale = !empty($more['for_sale']);
    $properties[] = [
        'slug' => $more['slug'], 'name' => $name, 'city' => $city, 'state' => $state, 'year' => $year,
        'services' => $spec['Services'] ?? 'Design + Build', 'tagline' => $tagline, 'concept' => $concept,
        'sqft' => $strip($spec['Construction'] ?? ''), 'lot_sqft' => $strip($spec['Lot'] ?? ''),
        'beds' => $spec['Bedrooms'] ?? '', 'baths' => $spec['Bathrooms'] ?? '', 'views' => $more['views'] ?? '',
        'materials' => $more['materials'] ?? [], 'highlights' => $more['highlights'] ?? [], 'amenities' => $sale ? $amenities : [],
        'published' => 1, 'in_projects' => 1, 'featured' => 1, 'for_sale' => (int) $sale, 'sale_status' => 'available',
        'photos' => $photos,
        // photos the approved design uses on the Home page row and the listing mosaic (positions in $photos)
    ] + (['vail-ii' => ['picks' => ['mosaic' => [3, 1]]], 'bentwater' => ['picks' => ['feature' => 26, 'mosaic' => [26, 22]]]][$more['slug']] ?? []);
}
foreach (['[Home name 1]', '[Home name 2]'] as $i => $name) {
    $properties[] = ['slug' => 'coming-soon-' . ($i + 1), 'name' => $name, 'city' => '[Location]', 'state' => '', 'year' => '',
        'highlights' => ['[Highlights]'], 'published' => 1, 'in_projects' => 0, 'featured' => 0, 'for_sale' => 1, 'sale_status' => 'soon', 'photos' => []];
}

echo "Site images\n";
$team = [
    ['name' => 'Luis *M*artinez Gallardo', 'role' => 'Lead designer · Lead builder', 'focus' => '50% 30%', 'photo' => $store('assets/1b2363aee74a3bbcb2713b07d848f4bf.jpg', 'site')],
    ['name' => 'Luis Martinez *G*allardo Barbedillo', 'role' => 'Designer', 'focus' => '50% 35%', 'photo' => $store('assets/luis-mgb-close.jpg', 'site')],
    ['name' => 'Abel Martinez Gallardo *B*arbedillo', 'role' => 'Builder · Marketer', 'focus' => '50% 15%', 'photo' => $store('assets/ca487a34c557b6a23823b803e5deffbc.jpg', 'site')],
];
$images = [
    'about_image' => $store('assets/bentwater-beams-wide.jpg', 'site'),
    'founder_image' => $store('assets/2ec383cfebb99a405c9b2d1dda5987eb.jpg', 'site'),
    'contact_image' => $store('assets/wood-harbour-exterior-3-wide.jpg', 'site'),
];
copy("$repo/assets/c3eab8abb4d40941e384777aeca0b9cb.png", ROOT_DIR . '/assets/img/logo.png');
copy("$repo/assets/af3ca6cdc296f13ab53dad391cff3a34.png", ROOT_DIR . '/assets/img/logo-white.png');

file_put_contents(APP_DIR . '/seed.json', json_encode(['properties' => $properties, 'team' => $team, 'images' => $images], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo 'Done: ' . count($properties) . " properties\n";
