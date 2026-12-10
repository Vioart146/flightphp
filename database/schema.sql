PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    is_active INTEGER NOT NULL DEFAULT 1
        CHECK (is_active IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE school_members (
    id INTEGER PRIMARY KEY,
    user_id INTEGER UNIQUE
        REFERENCES users(id) ON DELETE SET NULL,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    member_type TEXT NOT NULL
        CHECK (member_type IN ('etudiant', 'professeur', 'nettoyeur', 'surveillant')),
    deleted_at TEXT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE COLLATE NOCASE,
    deleted_at TEXT
);

CREATE TABLE locations (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE COLLATE NOCASE,
    deleted_at TEXT
);

CREATE TABLE found_items (
    id INTEGER PRIMARY KEY,
    category_id INTEGER NOT NULL REFERENCES categories(id),
    location_id INTEGER NOT NULL REFERENCES locations(id),
    reported_by_id INTEGER NOT NULL REFERENCES school_members(id),
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    found_at TEXT NOT NULL CHECK (date(found_at) IS NOT NULL),
    status TEXT NOT NULL DEFAULT 'disponible'
        CHECK (status IN ('disponible', 'reclame', 'retourne', 'archive')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    returned_at TEXT,
    deleted_at TEXT
);

CREATE TABLE claims (
    id INTEGER PRIMARY KEY,
    found_item_id INTEGER NOT NULL REFERENCES found_items(id),
    claimant_id INTEGER NOT NULL REFERENCES school_members(id),
    reviewed_by_id INTEGER REFERENCES users(id),
    status TEXT NOT NULL DEFAULT 'en attente'
        CHECK (status IN ('en attente', 'approuve', 'rejete')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TEXT,
    deleted_at TEXT
);

CREATE INDEX idx_members_user
    ON school_members(user_id);

CREATE INDEX idx_items_listing
    ON found_items(status, category_id, location_id, found_at);

CREATE INDEX idx_items_reporter
    ON found_items(reported_by_id);

CREATE INDEX idx_claims_item_status
    ON claims(found_item_id, status);

CREATE INDEX idx_claims_claimant
    ON claims(claimant_id, created_at);

-- Un seul demandeur peut avoir une réclamation approuvée par objet.
CREATE UNIQUE INDEX uq_claim_one_approved_per_item
    ON claims(found_item_id)
    WHERE status = 'approuve' AND deleted_at IS NULL;