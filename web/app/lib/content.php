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

/** Where the video tour is shown when a property has both a project page and a listing. */
const VIDEO_PLACES = ['projects' => 'Project page', 'sale' => 'Homes for Sale listing', 'both' => 'Both pages'];

const SERVICES = ['Design + Build', 'Build only', 'Design only'];

/** Property texts that have a Spanish version, stored in a column with the same name plus "_es". */
const TRANSLATED_FIELDS = ['tagline', 'concept', 'views', 'materials', 'highlights', 'amenities'];

/** Site texts (settings) that have a Spanish version, stored under the same key plus "_es". */
const TRANSLATED_SETTINGS = ['hours', 'home_opening', 'home_opening_accent', 'projects_intro', 'sale_intro', 'soon_intro', 'contact_title',
    'about_eyebrow', 'about_title', 'about_lead', 'philosophy_lead', 'philosophy_body', 'founder_eyebrow', 'founder_bio', 'founder_stats',
    'process_title', 'process_steps'];

/** On Spanish pages, put the Spanish text in place of the English one wherever it was filled in. */
function localize(array $row, array $fields): array
{
    if (lang() === 'es') {
        foreach ($fields as $field) {
            if (!empty($row[$field . '_es'])) {
                $row[$field] = $row[$field . '_es'];
            }
        }
    }
    return $row;
}

/** Decode the JSON columns of a property and attach its cover. */
function hydrate_property(array $p): array
{
    foreach (['materials', 'highlights', 'amenities', 'materials_es', 'highlights_es', 'amenities_es', 'pick_mosaic'] as $list) {
        $p[$list] = json_decode($p[$list], true) ?: [];
    }
    $p = localize($p, TRANSLATED_FIELDS);
    $on = json_decode($p['sections'], true) ?: [];
    $p['sections'] = [];
    foreach (SECTIONS as $key => $_) {
        $p['sections'][$key] = (bool) ($on[$key] ?? ($key !== 'video'));
    }
    $p['video_in'] = isset(VIDEO_PLACES[$on['video_in'] ?? '']) ? $on['video_in'] : 'projects';
    $p['soon_home'] = !empty($on['soon_home']); // a "Coming soon" home that is also shown on the Home page
    $p['location'] = implode(', ', array_filter([$p['city'], $p['state']]));
    return $p;
}

/** Whether a section is ticked and has something to show. */
/**
 * Whether the video tour goes on this page: 'projects' or 'sale'. A property with only one of
 * the two pages shows it there, whatever was chosen.
 */
function shows_video(array $p, string $page): bool
{
    if (!shows($p, 'video')) {
        return false;
    }
    $both = $p['published'] && $p['in_projects'] && $p['for_sale'];
    return !$both || in_array($p['video_in'], [$page, 'both'], true);
}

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

/** Photo of the "Homes for sale" row on the Home page: the one picked in the dashboard, or the cover. */
function feature_photo(array $p): ?array
{
    $picked = $p['pick_feature'] ? row('SELECT * FROM photos WHERE id = ? AND property_id = ?', [$p['pick_feature'], $p['id']]) : null;
    return $picked ?? $p['cover'];
}

/**
 * The three photos at the top of a listing: the cover, then the two picked in the
 * dashboard. Missing picks are filled with the next photos in order.
 */
function mosaic_photos(array $p, array $photos): array
{
    $byId = array_column($photos, null, 'id');
    $cover = $photos[0] ?? null;
    $side = [];
    foreach ($p['pick_mosaic'] as $id) {
        if (isset($byId[$id]) && $byId[$id] !== $cover) {
            $side[$id] = $byId[$id];
        }
    }
    foreach (array_slice($photos, 1) as $photo) {
        $side[$photo['id']] ??= $photo;
    }
    return $cover ? [$cover, ...array_slice(array_values($side), 0, 2)] : [];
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
    return $value === '' ? '' : (stripos($value, 'sq') === false ? $value . ' ' . t('sq ft') : $value);
}

function price_label(array $p): string
{
    if ($p['sale_status'] === 'sold') {
        return ''; // a sold home has no price to show
    }
    if ($p['price_on_request'] || $p['price'] === '') {
        return t('Price upon request');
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

/** A site text; on Spanish pages its Spanish version when there is one. */
function setting(string $key, string $default = ''): string
{
    $all = settings();
    if (lang() === 'es' && ($all[$key . '_es'] ?? '') !== '') {
        return $all[$key . '_es'];
    }
    return $all[$key] ?? $default;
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
        return localize($m, ['role']);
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
    $parts = ['sqft' => sqft($p['sqft']), 'beds' => $p['beds'] !== '' ? $p['beds'] . ' ' . t('bd') : '', 'baths' => $p['baths'] !== '' ? $p['baths'] . ' ' . t('ba') : ''];
    return implode(' · ', array_filter(array_map(fn ($k) => $parts[$k], $order)));
}
