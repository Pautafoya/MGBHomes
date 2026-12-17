<?php
declare(strict_types=1);

/** Sections a property page can show. Each one is a checkbox in the dashboard. */
const SECTIONS = [
    'concept'    => ['Design concept', 'The description next to the title'],
    'specs'      => ['Specs', 'Construction, lot, bedrooms, bathrooms'],
    'gallery'    => ['Photo gallery', 'Every photo, uncropped'],
    'video'      => ['Video tour', 'YouTube or Vimeo link'],
    'highlights' => ['Highlights', 'Listing page'],
    'amenities'  => ['Community amenities', 'Listing page'],
    'materials'  => ['Materials', 'Listing page'],
    'form'       => ['Inquiry form', 'Listing page'],
    'related'    => ['Other homes for sale', 'Listing page'],
];

const SALE_STATUS = ['available' => 'Available', 'contract' => 'Under contract', 'sold' => 'Sold', 'soon' => 'Coming soon'];

const SERVICES = ['Design + Build', 'Build only', 'Design only'];

/** Decode the JSON columns of a property and attach its cover. */
function hydrate_property(array $p): array
{
    foreach (['materials', 'highlights', 'amenities'] as $list) {
        $p[$list] = json_decode($p[$list], true) ?: [];
    }
    $on = json_decode($p['sections'], true) ?: [];
    $p['sections'] = [];
    foreach (SECTIONS as $key => $_) {
        $p['sections'][$key] = (bool) ($on[$key] ?? ($key !== 'video'));
    }
    $p['location'] = implode(', ', array_filter([$p['city'], $p['state']]));
    return $p;
}

/** Whether a section is ticked and has something to show. */
function shows(array $p, string $section): bool
{
    if (!$p['sections'][$section]) {
        return false;
    }
    return match ($section) {
        'concept'    => $p['tagline'] !== '' || $p['concept'] !== '',
        'highlights' => (bool) $p['highlights'],
        'amenities'  => (bool) $p['amenities'],
        'materials'  => (bool) $p['materials'],
        'video'      => video_embed($p['video_url']) !== null,
        default      => true,
    };
}

/** Properties matching a filter, in dashboard order, each with its cover photo. */
function properties(string $where = '1', array $params = []): array
{
    $list = array_map('hydrate_property', rows("SELECT * FROM properties WHERE $where ORDER BY position, id", $params));
    if (!$list) {
        return [];
    }
    $ids = implode(',', array_map(fn ($p) => (int) $p['id'], $list));
    $covers = [];
    foreach (rows("SELECT * FROM photos WHERE property_id IN ($ids) ORDER BY position DESC, id DESC") as $photo) {
        $covers[$photo['property_id']] = $photo; // the last one written is the first in order
    }
    foreach ($list as &$p) {
        $p['cover'] = $covers[$p['id']] ?? null;
    }
    return $list;
}

function property_by_slug(string $slug): ?array
{
    return properties('slug = ?', [$slug])[0] ?? null;
}

function property_by_id(int $id): ?array
{
    return properties('id = ?', [$id])[0] ?? null;
}

function photos_of(int $propertyId): array
{
    return rows('SELECT * FROM photos WHERE property_id = ? ORDER BY position, id', [$propertyId]);
}

/** Position of a published project in the portfolio, as "01", "02"… */
function project_number(array $p): string
{
    $ids = array_column(rows('SELECT id FROM properties WHERE published = 1 AND in_projects = 1 ORDER BY position, id'), 'id');
    $index = array_search($p['id'], $ids);
    return str_pad((string) ($index === false ? 0 : $index + 1), 2, '0', STR_PAD_LEFT);
}

/** "2,936 sq ft" from whatever was typed in the dashboard. */
function sqft(string $value): string
{
    return $value === '' ? '' : (stripos($value, 'sq') === false ? "$value sq ft" : $value);
}

function price_label(array $p): string
{
    if ($p['price_on_request'] || $p['price'] === '') {
        return 'Price upon request';
    }
    return str_starts_with($p['price'], '$') ? $p['price'] : '$' . $p['price'];
}

/** Embeddable player URL for a YouTube or Vimeo link, or null. */
function video_embed(string $url): ?string
{
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{6,})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

/** All site settings, loaded once per request. */
function settings(): array
{
    static $all = null;
    return $all ??= array_column(rows('SELECT key, value FROM settings'), 'value', 'key');
}

function setting(string $key, string $default = ''): string
{
    return settings()[$key] ?? $default;
}

function save_setting(string $key, string $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
}

/** A setting that holds an uploaded image: ['file', 'width', 'height'] or null. */
function setting_image(string $key): ?array
{
    $image = json_decode(setting($key), true);
    return is_array($image) && !empty($image['file']) ? $image : null;
}

function team(): array
{
    return array_map(function (array $m) {
        $m['photo'] = json_decode($m['photo'], true) ?: null;
        return $m;
    }, rows('SELECT * FROM team ORDER BY position, id'));
}

/** "Montgomery, TX" for cards: the state as its two-letter code when it is a US state. */
function short_location(array $p): string
{
    static $codes = ['alabama' => 'AL', 'alaska' => 'AK', 'arizona' => 'AZ', 'arkansas' => 'AR', 'california' => 'CA', 'colorado' => 'CO', 'connecticut' => 'CT', 'delaware' => 'DE', 'florida' => 'FL', 'georgia' => 'GA', 'hawaii' => 'HI', 'idaho' => 'ID', 'illinois' => 'IL', 'indiana' => 'IN', 'iowa' => 'IA', 'kansas' => 'KS', 'kentucky' => 'KY', 'louisiana' => 'LA', 'maine' => 'ME', 'maryland' => 'MD', 'massachusetts' => 'MA', 'michigan' => 'MI', 'minnesota' => 'MN', 'mississippi' => 'MS', 'missouri' => 'MO', 'montana' => 'MT', 'nebraska' => 'NE', 'nevada' => 'NV', 'new hampshire' => 'NH', 'new jersey' => 'NJ', 'new mexico' => 'NM', 'new york' => 'NY', 'north carolina' => 'NC', 'north dakota' => 'ND', 'ohio' => 'OH', 'oklahoma' => 'OK', 'oregon' => 'OR', 'pennsylvania' => 'PA', 'rhode island' => 'RI', 'south carolina' => 'SC', 'south dakota' => 'SD', 'tennessee' => 'TN', 'texas' => 'TX', 'utah' => 'UT', 'vermont' => 'VT', 'virginia' => 'VA', 'washington' => 'WA', 'west virginia' => 'WV', 'wisconsin' => 'WI', 'wyoming' => 'WY'];
    $state = $codes[strtolower($p['state'])] ?? $p['state'];
    return implode(', ', array_filter([$p['city'], $state]));
}

/** "3 bd · 3.5 ba · 2,800 sq ft" from the fields that are filled in. */
function quick_facts(array $p, array $order = ['sqft', 'beds', 'baths']): string
{
    $parts = ['sqft' => sqft($p['sqft']), 'beds' => $p['beds'] !== '' ? $p['beds'] . ' bd' : '', 'baths' => $p['baths'] !== '' ? $p['baths'] . ' ba' : ''];
    return implode(' · ', array_filter(array_map(fn ($k) => $parts[$k], $order)));
}
