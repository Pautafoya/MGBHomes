<?php
declare(strict_types=1);

/** Starting content, loaded once when the database is created. Everything here is editable in the dashboard. */
function seed_database(PDO $pdo): void
{
    $seed = json_decode((string) @file_get_contents(APP_DIR . '/seed.json'), true) ?: ['properties' => [], 'team' => [], 'images' => []];
    $put = function (string $table, array $data) use ($pdo): int {
        $cols = array_keys($data);
        $pdo->prepare("INSERT INTO $table (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute(array_values($data));
        return (int) $pdo->lastInsertId();
    };
    $es = require APP_DIR . '/seed-es.php';
    $pdo->beginTransaction();

    foreach ($seed['properties'] as $position => $p) {
        $photos = $p['photos'];
        $picks = $p['picks'] ?? [];
        unset($p['photos'], $p['picks']);
        foreach ($es['properties'][$p['slug']] ?? [] as $field => $text) {
            $p[$field . '_es'] = $text;
        }
        foreach (['materials', 'highlights', 'amenities', 'materials_es', 'highlights_es', 'amenities_es'] as $list) {
            $p[$list] = json_encode($p[$list] ?? [], JSON_UNESCAPED_UNICODE);
        }
        $id = $put('properties', $p + ['position' => $position]);
        $ids = [];
        foreach ($photos as $i => $photo) {
            $ids[$i] = $put('photos', ['property_id' => $id, 'position' => $i] + $photo);
        }
        // photos chosen for the Home page row and the listing mosaic, given as positions
        $pdo->prepare('UPDATE properties SET pick_feature = ?, pick_mosaic = ? WHERE id = ?')->execute([
            $ids[$picks['feature'] ?? -1] ?? null,
            json_encode(array_values(array_filter(array_map(fn ($i) => $ids[$i] ?? null, $picks['mosaic'] ?? [])))),
            $id,
        ]);
    }
    foreach ($seed['team'] as $position => $member) {
        $member['photo'] = json_encode($member['photo']);
        $member['role_es'] = $es['team'][$position] ?? '';
        $put('team', $member + ['position' => $position]);
    }

    $settings = [
        // contact
        'phone' => '(936) 263-1239',
        'email' => 'info@mgbcustomhomes.com',
        'notify_email' => 'info@mgbcustomhomes.com',
        'address' => "MGB Custom Homes\nHouston, Texas",
        'hours' => 'Monday to Saturday, 7:00 am – 7:00 pm · Sunday closed',
        'instagram' => 'https://www.instagram.com/mgb.customhomes/',
        'facebook' => 'https://www.facebook.com/profile.php?id=61591406476649',
        // home
        'home_opening' => 'Most houses are dwellings enclosed by four walls. Mix the right materials, orientation, light, sensations, and needs, and the result is a refuge, a place of peace and joy.',
        'home_opening_accent' => "That's what we design and build.",
        // page introductions
        'projects_intro' => 'Finished homes designed and built by MGB.',
        'sale_intro' => 'Available homes designed and built by MGB.',
        'soon_intro' => 'Future homes designed and built by MGB.',
        // about
        'about_eyebrow' => 'About MGB · Since 2024',
        'about_title' => "A home should\nbe a refuge.",
        'about_lead' => 'A place to find peace, experience joy, and feel entirely at home.',
        'cities' => "Houston\nRiver Oaks\nHunters Creek Village\nPiney Point Village\nBunker Hill Village\nWest University Place\nSouthside Place\nTanglewood\nBellaire\nGreater Memorial\nGalleria-Uptown\nCypress\nThe Woodlands\nMontgomery",
        'philosophy_lead' => 'We believe architecture should do more than provide shelter; it should enrich the experience of everyday life.',
        'philosophy_body' => 'At MGB, we create thoughtfully designed, deeply personal spaces that reflect the people who inhabit them. Each home is a tailored refuge, shaped by the relationship between architecture, nature, and the art of living.',
        'founder_eyebrow' => 'Founder · Lead designer & builder',
        'founder_name' => 'Luis Martinez Gallardo',
        'founder_bio' => "Born in Guadalajara, Mexico, Luis graduated in architecture from I.T.E.S.O. University in 1995 and launched a design-build career leading projects across Guadalajara, Chapala, Rio Lagartos, Houston, Montgomery, Navasota, Austin, Louisiana and San Antonio.\n\nIn 2024, Luis and his family created MGB Homes with the intention of bringing innovation and uniqueness to the housing landscape.",
        'founder_stats' => "1995 | Architecture, I.T.E.S.O.\n9 | Cities built in\n2024 | MGB Homes founded",
        'process_title' => 'One team, start to finish',
        'process_steps' => "Design | Site visit, program and the architectural plans.\nBudget & permits | Materials, engineering and city approvals.\nBuild | Construction led by the same team that drew it.\nKeys | Final walkthrough and handover of your home.",
        // contact page
        'contact_title' => 'Your home starts with a conversation.',
    ];
    foreach ($es['settings'] as $key => $value) {
        $settings[$key . '_es'] = $value;
    }
    foreach ($seed['images'] as $key => $image) {
        $settings[$key] = json_encode($image);
    }
    foreach ($settings as $key => $value) {
        $put('settings', ['key' => $key, 'value' => $value]);
    }
    $pdo->commit();
}
