-- MGB Custom Homes — database tables (SQLite)

CREATE TABLE properties (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    slug             TEXT NOT NULL UNIQUE,
    name             TEXT NOT NULL,
    city             TEXT NOT NULL DEFAULT '',
    state            TEXT NOT NULL DEFAULT '',
    year             TEXT NOT NULL DEFAULT '',
    services         TEXT NOT NULL DEFAULT 'Design + Build',
    tagline          TEXT NOT NULL DEFAULT '',   -- first sentence of the concept, shown in black
    concept          TEXT NOT NULL DEFAULT '',   -- rest of the concept, shown in gray
    sqft             TEXT NOT NULL DEFAULT '',
    lot_sqft         TEXT NOT NULL DEFAULT '',
    beds             TEXT NOT NULL DEFAULT '',
    baths            TEXT NOT NULL DEFAULT '',
    views            TEXT NOT NULL DEFAULT '',
    materials        TEXT NOT NULL DEFAULT '[]', -- JSON lists
    highlights       TEXT NOT NULL DEFAULT '[]',
    amenities        TEXT NOT NULL DEFAULT '[]',
    tagline_es       TEXT NOT NULL DEFAULT '',   -- Spanish versions; empty = the English text is shown
    concept_es       TEXT NOT NULL DEFAULT '',
    views_es         TEXT NOT NULL DEFAULT '',
    materials_es     TEXT NOT NULL DEFAULT '[]',
    highlights_es    TEXT NOT NULL DEFAULT '[]',
    amenities_es     TEXT NOT NULL DEFAULT '[]',
    pick_feature     INTEGER,                    -- photo id used on the Home page row (empty = cover)
    pick_mosaic      TEXT NOT NULL DEFAULT '[]', -- JSON: ids of the two side photos of the listing
    video_url        TEXT NOT NULL DEFAULT '',
    sections         TEXT NOT NULL DEFAULT '{}', -- JSON map: which sections the page shows
    published        INTEGER NOT NULL DEFAULT 0,
    in_projects      INTEGER NOT NULL DEFAULT 1, -- listed under Projects
    featured         INTEGER NOT NULL DEFAULT 0, -- shown on the Home page
    for_sale         INTEGER NOT NULL DEFAULT 0, -- listed under Homes for Sale
    sale_status      TEXT NOT NULL DEFAULT 'available', -- available | contract | sold | soon
    price            TEXT NOT NULL DEFAULT '',
    price_on_request INTEGER NOT NULL DEFAULT 1,
    position         INTEGER NOT NULL DEFAULT 0,
    created_at       TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE photos (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    file        TEXT NOT NULL,              -- base name inside uploads/p/<property_id>/
    width       INTEGER NOT NULL,
    height      INTEGER NOT NULL,
    alt         TEXT NOT NULL DEFAULT '',
    position    INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX photos_property ON photos(property_id, position);

CREATE TABLE team (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    name     TEXT NOT NULL,                 -- *X* marks the green letter
    role     TEXT NOT NULL DEFAULT '',
    role_es  TEXT NOT NULL DEFAULT '',      -- Spanish version; empty = the English text is shown
    photo    TEXT NOT NULL DEFAULT '',      -- JSON {file, width, height} in uploads/site/
    focus    TEXT NOT NULL DEFAULT '50% 30%',
    position INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE settings (
    key   TEXT PRIMARY KEY,
    value TEXT NOT NULL DEFAULT ''
);

CREATE TABLE messages (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    property_id INTEGER REFERENCES properties(id) ON DELETE SET NULL,
    subject     TEXT NOT NULL DEFAULT '',
    first_name  TEXT NOT NULL DEFAULT '',
    last_name   TEXT NOT NULL DEFAULT '',
    email       TEXT NOT NULL DEFAULT '',
    phone       TEXT NOT NULL DEFAULT '',
    topic       TEXT NOT NULL DEFAULT '',
    message     TEXT NOT NULL DEFAULT '',
    ip          TEXT NOT NULL DEFAULT '',
    is_read     INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT NOT NULL UNIQUE,
    name          TEXT NOT NULL DEFAULT '',
    password_hash TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE login_attempts (
    ip TEXT NOT NULL,
    at INTEGER NOT NULL
);
