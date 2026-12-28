<?php
declare(strict_types=1);

/** Dashboard routes. Every page asks for a signed-in user; every POST checks the CSRF token. */

function admin_render(string $view, array $data = []): void
{
    $data += ['user' => current_user(), 'flash' => flash(), 'unread' => (int) row('SELECT COUNT(*) AS n FROM messages WHERE is_read = 0')['n']];
    render("admin/$view", $data, 'admin/layout');
}

/** Guard for dashboard actions. */
function admin_post(): void
{
    require_login();
    csrf_check();
}

/** Read the property form into database columns. */
function property_from_post(): array
{
    $sections = [];
    foreach (SECTIONS as $key => $_) {
        $sections[$key] = isset($_POST['sections'][$key]);
    }
    $sections['video_in'] = isset(VIDEO_PLACES[post('video_in')]) ? post('video_in') : 'projects';
    $sections['soon_home'] = isset($_POST['soon_home']);
    $status = post('sale_status');
    return [
        'name' => post('name') ?: 'Untitled property',
        'city' => post('city'), 'state' => post('state'), 'year' => post('year'),
        'services' => in_array(post('services'), SERVICES, true) ? post('services') : SERVICES[0],
        'tagline' => post('tagline'), 'concept' => post('concept'),
        'sqft' => post('sqft'), 'lot_sqft' => post('lot_sqft'), 'beds' => post('beds'), 'baths' => post('baths'), 'views' => post('views'),
        'materials' => json_encode(lines(post('materials')), JSON_UNESCAPED_UNICODE),
        'highlights' => json_encode(lines(post('highlights')), JSON_UNESCAPED_UNICODE),
        'amenities' => json_encode(lines(post('amenities')), JSON_UNESCAPED_UNICODE),
        'tagline_es' => post('tagline_es'), 'concept_es' => post('concept_es'), 'views_es' => post('views_es'),
        'materials_es' => json_encode(lines(post('materials_es')), JSON_UNESCAPED_UNICODE),
        'highlights_es' => json_encode(lines(post('highlights_es')), JSON_UNESCAPED_UNICODE),
        'amenities_es' => json_encode(lines(post('amenities_es')), JSON_UNESCAPED_UNICODE),
        'video_url' => post('video_url'),
        'sections' => json_encode($sections),
        'published' => (int) isset($_POST['published']),
        'in_projects' => (int) isset($_POST['in_projects']),
        'featured' => (int) isset($_POST['featured']),
        'for_sale' => (int) isset($_POST['for_sale']),
        'sale_status' => isset(SALE_STATUS[$status]) ? $status : 'available',
        'price' => post('price'),
        'price_on_request' => (int) isset($_POST['price_on_request']),
        'updated_at' => date('Y-m-d H:i:s'),
    ];
}

/** A page address nobody else is using. */
function unique_slug(string $wanted, int $exceptId = 0): string
{
    $base = slugify($wanted);
    $slug = $base;
    for ($n = 2; row('SELECT 1 FROM properties WHERE slug = ? AND id != ?', [$slug, $exceptId]); $n++) {
        $slug = "$base-$n";
    }
    return $slug;
}

/** Store an uploaded image field, or return null when nothing usable was sent. */
function uploaded_image(string $field, string $dir): ?array
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The upload did not finish. The file may be larger than the server allows.');
    }
    return image_store($file['tmp_name'], $dir);
}

/** Save the order sent by a drag-and-drop list: {"ids": [3, 1, 2]}. */
function reorder(string $table, string $scope = '', array $scopeParams = []): never
{
    $ids = json_decode((string) file_get_contents('php://input'), true)['ids'] ?? [];
    foreach (array_values(array_filter($ids, 'is_numeric')) as $position => $id) {
        q("UPDATE $table SET position = ? WHERE id = ?" . ($scope ? " AND $scope" : ''), [$position, (int) $id, ...$scopeParams]);
    }
    json_out(['ok' => true]);
}

// ── access ───────────────────────────────────────────────────────────────────

route('GET', '/admin', fn () => redirect('admin/properties'));

$setup = function () {
    if (rows('SELECT 1 FROM users LIMIT 1')) {
        redirect('admin/login');
    }
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email.';
        } elseif (strlen($_POST['password'] ?? '') < 10) {
            $error = 'Use a password of at least 10 characters.';
        } else {
            insert('users', ['email' => strtolower(post('email')), 'name' => post('name'), 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]);
            login(post('email'), $_POST['password']);
            redirect('admin/properties');
        }
    }
    render('admin/access', ['mode' => 'setup', 'error' => $error], 'admin/bare');
};
route('GET', '/admin/setup', $setup);
route('POST', '/admin/setup', $setup);

$signIn = function () {
    if (current_user()) {
        redirect('admin/properties');
    }
    if (!rows('SELECT 1 FROM users LIMIT 1')) {
        redirect('admin/setup');
    }
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (login_blocked()) {
            $error = 'Too many attempts. Wait 15 minutes and try again.';
        } elseif (login(post('email'), $_POST['password'] ?? '')) {
            redirect('admin/properties');
        } else {
            $error = 'That email and password do not match.';
        }
    }
    render('admin/access', ['mode' => 'login', 'error' => $error], 'admin/bare');
};
route('GET', '/admin/login', $signIn);
route('POST', '/admin/login', $signIn);

// Forgot the password: the answer is the same whether or not the account exists.
$forgot = function () {
    if (current_user()) {
        redirect('admin/properties');
    }
    $error = $notice = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (login_blocked()) {
            $error = 'Too many attempts. Wait 15 minutes and try again.';
        } else {
            q('INSERT INTO login_attempts (ip, at) VALUES (?, ?)', [client_ip(), time()]);
            if ($user = row('SELECT * FROM users WHERE email = ?', [strtolower(post('email'))])) {
                send_reset_link($user);
            }
            $notice = 'If there is an account with that email, we just sent it a link to choose a new password. It works for one hour. Check the spam folder too.';
        }
    }
    render('admin/access', ['mode' => 'forgot', 'error' => $error, 'notice' => $notice], 'admin/bare');
};
route('GET', '/admin/forgot', $forgot);
route('POST', '/admin/forgot', $forgot);

$reset = function (string $code) {
    header('Referrer-Policy: no-referrer'); // the address holds the code: never pass it on to other sites
    $user = reset_user($code);
    $error = null;
    if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $password = $_POST['password'] ?? '';
        if (!is_string($password) || strlen($password) < 10) {
            $error = 'Use a password of at least 10 characters.';
        } else {
            update('users', (int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
            login($user['email'], $password);
            flash('Your new password is saved.');
            redirect('admin/properties');
        }
    }
    render('admin/access', ['mode' => $user ? 'reset' : 'expired', 'error' => $error], 'admin/bare');
};
route('GET', '/admin/reset/{code}', $reset);
route('POST', '/admin/reset/{code}', $reset);

route('POST', '/admin/logout', function () {
    csrf_check();
    logout();
    redirect('admin/login');
});

// ── properties ───────────────────────────────────────────────────────────────

route('GET', '/admin/properties', function () {
    require_login();
    admin_render('properties', ['section' => 'properties', 'title' => 'Properties', 'properties' => properties()]);
});

route('POST', '/admin/properties/order', function () {
    admin_post();
    reorder('properties');
});

route('GET', '/admin/properties/new', function () {
    require_login();
    $blank = hydrate_property(['id' => 0, 'slug' => '', 'name' => '', 'city' => '', 'state' => 'Texas', 'year' => date('Y'), 'services' => SERVICES[0], 'tagline' => '', 'concept' => '',
        'sqft' => '', 'lot_sqft' => '', 'beds' => '', 'baths' => '', 'views' => '', 'materials' => '[]', 'highlights' => '[]', 'amenities' => '[]', 'video_url' => '', 'sections' => '{}',
        'published' => 0, 'in_projects' => 1, 'featured' => 0, 'for_sale' => 0, 'sale_status' => 'available', 'price' => '', 'price_on_request' => 1,
        'tagline_es' => '', 'concept_es' => '', 'views_es' => '', 'materials_es' => '[]', 'highlights_es' => '[]', 'amenities_es' => '[]', 'pick_feature' => null, 'pick_mosaic' => '[]']);
    admin_render('property', ['section' => 'properties', 'title' => 'New property', 'p' => $blank, 'photos' => []]);
});

route('POST', '/admin/properties/new', function () {
    admin_post();
    $data = property_from_post();
    $data['slug'] = unique_slug(post('slug') ?: $data['name']);
    $data['position'] = (int) row('SELECT COALESCE(MAX(position), -1) + 1 AS n FROM properties')['n'];
    $id = insert('properties', $data);
    flash('Property created. Now add its photos.');
    redirect("admin/properties/$id#photos");
});

route('GET', '/admin/properties/{id}', function (string $id) {
    require_login();
    $p = property_by_id((int) $id) ?? not_found();
    admin_render('property', ['section' => 'properties', 'title' => $p['name'], 'p' => $p, 'photos' => photos_of($p['id'])]);
});

route('POST', '/admin/properties/{id}', function (string $id) {
    admin_post();
    $p = property_by_id((int) $id) ?? not_found();
    $data = property_from_post();
    $data['slug'] = unique_slug(post('slug') ?: $data['name'], $p['id']);
    update('properties', $p['id'], $data);
    flash('Changes saved.');
    redirect("admin/properties/{$p['id']}");
});

route('POST', '/admin/properties/{id}/delete', function (string $id) {
    admin_post();
    $p = property_by_id((int) $id) ?? not_found();
    q('DELETE FROM properties WHERE id = ?', [$p['id']]); // its photos rows go with it
    upload_dir_remove('p/' . $p['id']);
    flash($p['name'] . ' was deleted.');
    redirect('admin/properties');
});

route('POST', '/admin/properties/{id}/photos', function (string $id) {
    admin_post();
    $p = property_by_id((int) $id) ?? json_out(['error' => 'Property not found.'], 404);
    try {
        $image = uploaded_image('photo', 'p/' . $p['id']) ?? throw new RuntimeException('No file was received.');
    } catch (RuntimeException $e) {
        json_out(['error' => $e->getMessage()], 422);
    }
    $position = (int) row('SELECT COALESCE(MAX(position), -1) + 1 AS n FROM photos WHERE property_id = ?', [$p['id']])['n'];
    $photoId = insert('photos', ['property_id' => $p['id'], 'position' => $position, 'alt' => $p['name']] + $image);
    json_out(['id' => $photoId, 'thumb' => image_url('p/' . $p['id'], $image['file'], 's'), 'alt' => $p['name']]);
});

route('POST', '/admin/properties/{id}/photos/order', function (string $id) {
    admin_post();
    reorder('photos', 'property_id = ?', [(int) $id]);
});

route('POST', '/admin/photos/{id}/delete', function (string $id) {
    admin_post();
    $photo = row('SELECT * FROM photos WHERE id = ?', [(int) $id]) ?? json_out(['error' => 'Photo not found.'], 404);
    q('DELETE FROM photos WHERE id = ?', [$photo['id']]);
    image_delete('p/' . $photo['property_id'], $photo['file']);
    json_out(['ok' => true]);
});

// Choose where a photo is used: "feature" is the Home page row (one photo),
// "mosaic" the two side photos at the top of the listing. Posting it again undoes it.
route('POST', '/admin/photos/{id}/pick', function (string $id) {
    admin_post();
    $photo = row('SELECT * FROM photos WHERE id = ?', [(int) $id]) ?? json_out(['error' => 'Photo not found.'], 404);
    $p = property_by_id((int) $photo['property_id']);
    $feature = $p['pick_feature'];
    $mosaic = array_values(array_intersect($p['pick_mosaic'], array_column(photos_of($p['id']), 'id')));
    if (post('use') === 'feature') {
        $feature = $feature === $photo['id'] ? null : $photo['id'];
    } elseif (post('use') === 'mosaic') {
        $mosaic = in_array($photo['id'], $mosaic, true)
            ? array_values(array_diff($mosaic, [$photo['id']]))
            : array_slice([...$mosaic, $photo['id']], -2); // a third pick replaces the oldest
    }
    update('properties', $p['id'], ['pick_feature' => $feature, 'pick_mosaic' => json_encode($mosaic)]);
    json_out(['feature' => $feature, 'mosaic' => $mosaic]);
});

route('POST', '/admin/photos/{id}/alt', function (string $id) {
    admin_post();
    q('UPDATE photos SET alt = ? WHERE id = ?', [mb_substr(post('alt'), 0, 200), (int) $id]);
    json_out(['ok' => true]);
});

// ── team ─────────────────────────────────────────────────────────────────────

route('GET', '/admin/team', function () {
    require_login();
    admin_render('team', ['section' => 'team', 'title' => 'Team', 'team' => team()]);
});

route('POST', '/admin/team/order', function () {
    admin_post();
    reorder('team');
});

$saveMember = function (string $id = '0') {
    admin_post();
    $member = $id ? (row('SELECT * FROM team WHERE id = ?', [(int) $id]) ?? not_found()) : null;
    $data = ['name' => post('name') ?: 'New member', 'role' => post('role'), 'role_es' => post('role_es'), 'focus' => preg_match('/^\d{1,3}% \d{1,3}%$/', post('focus')) ? post('focus') : '50% 30%'];
    try {
        if ($image = uploaded_image('photo', 'site')) {
            $old = json_decode($member['photo'] ?? '', true);
            if (!empty($old['file'])) {
                image_delete('site', $old['file']);
            }
            $data['photo'] = json_encode($image);
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage());
        redirect('admin/team');
    }
    if ($member) {
        update('team', (int) $member['id'], $data);
    } else {
        insert('team', $data + ['position' => (int) row('SELECT COALESCE(MAX(position), -1) + 1 AS n FROM team')['n']]);
    }
    flash('Team saved.');
    redirect('admin/team');
};
route('POST', '/admin/team/new', fn () => $saveMember());
route('POST', '/admin/team/{id}', $saveMember);

route('POST', '/admin/team/{id}/delete', function (string $id) {
    admin_post();
    $member = row('SELECT * FROM team WHERE id = ?', [(int) $id]) ?? not_found();
    $photo = json_decode($member['photo'], true);
    if (!empty($photo['file'])) {
        image_delete('site', $photo['file']);
    }
    q('DELETE FROM team WHERE id = ?', [$member['id']]);
    flash('Team member removed.');
    redirect('admin/team');
});

// ── site settings ────────────────────────────────────────────────────────────

/** Editable texts, grouped as they appear in the dashboard: key => [label, type, hint]. */
const SETTING_GROUPS = [
    'Contact' => [
        'phone' => ['Phone', 'text', ''],
        'email' => ['Public email', 'text', 'Shown on the site.'],
        'notify_email' => ['Send inquiries to', 'text', 'Messages from the forms are emailed here.'],
        'address' => ['Address', 'area', 'Two short lines, shown in the footer.'],
        'hours' => ['Hours', 'text', ''],
        'instagram' => ['Instagram link', 'text', ''],
        'facebook' => ['Facebook link', 'text', ''],
    ],
    'Home' => [
        'home_opening' => ['Opening text', 'area', ''],
        'home_opening_accent' => ['Closing sentence', 'text', 'Shown in gray, with the green full stop.'],
    ],
    'Page introductions' => [
        'projects_intro' => ['Projects', 'text', ''],
        'sale_intro' => ['Homes for sale', 'text', ''],
        'soon_intro' => ['Coming soon', 'text', ''],
        'contact_title' => ['Contact headline', 'text', ''],
        'contact_image' => ['Contact photo', 'image', 'Shown whole, never cropped.'],
    ],
    'About' => [
        'about_eyebrow' => ['Small heading', 'text', ''],
        'about_title' => ['Headline', 'area', 'One line of the headline per line.'],
        'about_lead' => ['Introduction', 'text', ''],
        'about_image' => ['Main photo', 'image', 'Shown whole, never cropped.'],
        'cities' => ['Where we build', 'area', 'One city per line.'],
        'philosophy_lead' => ['Design philosophy, headline', 'area', ''],
        'philosophy_body' => ['Design philosophy, text', 'area', ''],
        'founder_eyebrow' => ['Founder, small heading', 'text', ''],
        'founder_name' => ['Founder, name', 'text', ''],
        'founder_bio' => ['Founder, biography', 'area', 'Leave an empty line between paragraphs.'],
        'founder_image' => ['Founder, photo', 'image', ''],
        'founder_stats' => ['Founder, figures', 'area', 'One per line: figure | caption'],
        'process_title' => ['Process, headline', 'text', ''],
        'process_steps' => ['Process, steps', 'area', 'One per line: step | description'],
    ],
];

route('GET', '/admin/settings', function () {
    require_login();
    admin_render('settings', ['section' => 'settings', 'title' => 'Site settings']);
});

route('POST', '/admin/settings', function () {
    admin_post();
    try {
        foreach (SETTING_GROUPS as $fields) {
            foreach ($fields as $key => [, $type]) {
                if ($type !== 'image') {
                    save_setting($key, str_replace("\r", '', post($key)));
                    if (in_array($key, TRANSLATED_SETTINGS, true)) {
                        save_setting($key . '_es', str_replace("\r", '', post($key . '_es')));
                    }
                } elseif ($image = uploaded_image($key, 'site')) {
                    if ($old = setting_image($key)) {
                        image_delete('site', $old['file']);
                    }
                    save_setting($key, json_encode($image));
                }
            }
        }
        flash('Settings saved.');
    } catch (RuntimeException $e) {
        flash($e->getMessage());
    }
    redirect('admin/settings');
});

// ── messages and account ─────────────────────────────────────────────────────

route('GET', '/admin/messages', function () {
    require_login();
    $messages = rows('SELECT * FROM messages ORDER BY id DESC LIMIT 200');
    q('UPDATE messages SET is_read = 1 WHERE is_read = 0');
    admin_render('messages', ['section' => 'messages', 'title' => 'Messages', 'messages' => $messages]);
});

route('POST', '/admin/messages/{id}/delete', function (string $id) {
    admin_post();
    q('DELETE FROM messages WHERE id = ?', [(int) $id]);
    redirect('admin/messages');
});

route('GET', '/admin/account', function () {
    require_login();
    admin_render('account', ['section' => 'account', 'title' => 'Account']);
});

route('POST', '/admin/account', function () {
    admin_post();
    $user = row('SELECT * FROM users WHERE id = ?', [current_user()['id']]);
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $user['password_hash'])) {
        flash('The current password is not correct.');
    } elseif ($new !== '' && strlen($new) < 10) {
        flash('Use a password of at least 10 characters.');
    } elseif (!filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
        flash('Enter a valid email.');
    } else {
        $data = ['name' => post('name'), 'email' => strtolower(post('email'))];
        if ($new !== '') {
            $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        }
        update('users', (int) $user['id'], $data);
        flash('Account updated.');
    }
    redirect('admin/account');
});

// ── users ────────────────────────────────────────────────────────────────────
// Everyone with an account can do everything in the dashboard.

route('GET', '/admin/users', function () {
    require_login();
    admin_render('users', ['section' => 'users', 'title' => 'Users', 'users' => rows('SELECT id, email, name, created_at FROM users ORDER BY id')]);
});

route('POST', '/admin/users/new', function () {
    admin_post();
    $email = strtolower(post('email'));
    $password = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Enter a valid email.');
    } elseif (row('SELECT 1 FROM users WHERE email = ?', [$email])) {
        flash('There is already an account with that email.');
    } elseif (strlen($password) < 10) {
        flash('Use a password of at least 10 characters.');
    } else {
        insert('users', ['email' => $email, 'name' => post('name'), 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        flash('Account created for ' . $email . '. Share the password with them privately; they can change it under Account.');
    }
    redirect('admin/users');
});

/** Someone forgot their password: any user can set a new one for them. */
route('POST', '/admin/users/password', function () {
    admin_post();
    $target = row('SELECT id, email FROM users WHERE id = ?', [(int) post('id')]);
    $password = $_POST['password'] ?? '';
    if (!$target) {
        flash('Choose a user.');
    } elseif ((int) $target['id'] === (int) current_user()['id']) {
        flash('To change your own password, go to Account.');
    } elseif (!is_string($password) || strlen($password) < 10) {
        flash('Use a password of at least 10 characters.');
    } else {
        update('users', (int) $target['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        flash('New password saved for ' . $target['email'] . '. Share it with them privately; they can change it under Account.');
    }
    redirect('admin/users');
});

route('POST', '/admin/users/{id}/delete', function (string $id) {
    admin_post();
    if ((int) $id === (int) current_user()['id']) {
        flash('You cannot remove your own account.');
    } else {
        q('DELETE FROM users WHERE id = ?', [(int) $id]);
        flash('Account removed.');
    }
    redirect('admin/users');
});
