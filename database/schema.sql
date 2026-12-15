PRAGMA foreign_keys = ON;

CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY,
    courriel TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash TEXT NOT NULL,
    role_utilisateur TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role_utilisateur IN ('utilisateur', 'gestionnaire', 'administrateur')),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE clients (
    id INTEGER PRIMARY KEY,
    utilisateur_id INTEGER UNIQUE REFERENCES utilisateurs(id) ON DELETE SET NULL,
    prenom TEXT NOT NULL,
    nom TEXT NOT NULL,
    courriel TEXT NOT NULL UNIQUE COLLATE NOCASE,
    telephone TEXT,
    adresse TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE,
    description_categorie TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE produits (
    id INTEGER PRIMARY KEY,
    categorie_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    nom TEXT NOT NULL,
    description_produit TEXT NOT NULL DEFAULT '',
    prix REAL NOT NULL CHECK (prix >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE commandes (
    id INTEGER PRIMARY KEY,
    client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    statut TEXT NOT NULL DEFAULT 'draft'
        CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE lignes_commande (
    id INTEGER PRIMARY KEY,
    commande_id INTEGER NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    produit_id INTEGER NOT NULL REFERENCES produits(id) ON DELETE RESTRICT,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
    deleted_at TEXT
);

CREATE TABLE journal_actions (
    id INTEGER PRIMARY KEY,
    utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER NOT NULL,
    action_faite TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE fournisseurs (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE,
    coordonnees TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE achats (
    id INTEGER PRIMARY KEY,
    fournisseur_id INTEGER NOT NULL REFERENCES fournisseurs(id) ON DELETE RESTRICT,
    statut TEXT NOT NULL DEFAULT 'draft'
        CHECK (statut IN ('draft', 'ordered', 'received', 'cancelled')),
    total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE lignes_achat (
    id INTEGER PRIMARY KEY,
    achat_id INTEGER NOT NULL REFERENCES achats(id) ON DELETE CASCADE,
    produit_id INTEGER NOT NULL REFERENCES produits(id) ON DELETE RESTRICT,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    cout_unitaire REAL NOT NULL CHECK (cout_unitaire >= 0),
    deleted_at TEXT
);

CREATE TABLE parametres (
    cle TEXT PRIMARY KEY,
    valeur TEXT NOT NULL
);

CREATE INDEX idx_clients_nom ON clients(nom, prenom);
CREATE INDEX idx_produits_categorie ON produits(categorie_id);
CREATE INDEX idx_produits_nom ON produits(nom);
CREATE INDEX idx_commandes_client_date ON commandes(client_id, cree_le);
CREATE INDEX idx_commandes_statut_date ON commandes(statut, cree_le);
CREATE INDEX idx_lignes_commande_commande ON lignes_commande(commande_id);
CREATE INDEX idx_lignes_commande_produit ON lignes_commande(produit_id);
CREATE INDEX idx_achats_fournisseur_date ON achats(fournisseur_id, cree_le);
CREATE INDEX idx_achats_statut_date ON achats(statut, cree_le);
CREATE INDEX idx_lignes_achat_achat ON lignes_achat(achat_id);
CREATE INDEX idx_lignes_achat_produit ON lignes_achat(produit_id);

-- Les prix de ligne sont des instantanés : ils ne changent pas avec le prix du produit.
-- Les déclencheurs gardent le total de commande égal à la somme des lignes actives.
CREATE TRIGGER lignes_commande_total_insert
AFTER INSERT ON lignes_commande
BEGIN
    UPDATE commandes
    SET total = COALESCE((
        SELECT SUM(quantite * prix_unitaire)
        FROM lignes_commande
        WHERE commande_id = NEW.commande_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = NEW.commande_id;
END;

CREATE TRIGGER lignes_commande_total_update
AFTER UPDATE OF commande_id, quantite, prix_unitaire, deleted_at ON lignes_commande
BEGIN
    UPDATE commandes
    SET total = COALESCE((
        SELECT SUM(quantite * prix_unitaire)
        FROM lignes_commande
        WHERE commande_id = OLD.commande_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = OLD.commande_id;
    UPDATE commandes
    SET total = COALESCE((
        SELECT SUM(quantite * prix_unitaire)
        FROM lignes_commande
        WHERE commande_id = NEW.commande_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = NEW.commande_id AND NEW.commande_id <> OLD.commande_id;
END;

CREATE TRIGGER lignes_commande_total_delete
AFTER DELETE ON lignes_commande
BEGIN
    UPDATE commandes
    SET total = COALESCE((
        SELECT SUM(quantite * prix_unitaire)
        FROM lignes_commande
        WHERE commande_id = OLD.commande_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = OLD.commande_id;
END;

-- Les coûts d'achat sont des instantanés ; le total suit les lignes actives.
CREATE TRIGGER lignes_achat_total_insert
AFTER INSERT ON lignes_achat
BEGIN
    UPDATE achats
    SET total = COALESCE((
        SELECT SUM(quantite * cout_unitaire)
        FROM lignes_achat
        WHERE achat_id = NEW.achat_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = NEW.achat_id;
END;

CREATE TRIGGER lignes_achat_total_update
AFTER UPDATE OF achat_id, quantite, cout_unitaire, deleted_at ON lignes_achat
BEGIN
    UPDATE achats
    SET total = COALESCE((
        SELECT SUM(quantite * cout_unitaire)
        FROM lignes_achat
        WHERE achat_id = OLD.achat_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = OLD.achat_id;
    UPDATE achats
    SET total = COALESCE((
        SELECT SUM(quantite * cout_unitaire)
        FROM lignes_achat
        WHERE achat_id = NEW.achat_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = NEW.achat_id AND NEW.achat_id <> OLD.achat_id;
END;

CREATE TRIGGER lignes_achat_total_delete
AFTER DELETE ON lignes_achat
BEGIN
    UPDATE achats
    SET total = COALESCE((
        SELECT SUM(quantite * cout_unitaire)
        FROM lignes_achat
        WHERE achat_id = OLD.achat_id AND deleted_at IS NULL
    ), 0), modifie_le = CURRENT_TIMESTAMP
    WHERE id = OLD.achat_id;
END;
