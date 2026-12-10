PRAGMA foreign_keys = ON;

CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY,
    courriel TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE membres_ecole (
    id INTEGER PRIMARY KEY,
    utilisateur_id INTEGER UNIQUE
        REFERENCES utilisateurs(id) ON DELETE SET NULL,
    prenom TEXT NOT NULL,
    nom TEXT NOT NULL,
    type_membre TEXT NOT NULL
        CHECK (type_membre IN ('etudiant', 'professeur', 'nettoyeur', 'surveillant')),
    supprime_le TEXT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE,
    supprime_le TEXT
);

CREATE TABLE lieux (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE,
    supprime_le TEXT
);

CREATE TABLE objets_trouves (
    id INTEGER PRIMARY KEY,
    categorie_id INTEGER NOT NULL REFERENCES categories(id),
    lieu_id INTEGER NOT NULL REFERENCES lieux(id),
    declare_par_id INTEGER NOT NULL REFERENCES membres_ecole(id),
    titre TEXT NOT NULL,
    description TEXT NOT NULL,
    trouve_le TEXT NOT NULL CHECK (date(trouve_le) IS NOT NULL),
    statut TEXT NOT NULL DEFAULT 'disponible'
        CHECK (statut IN ('disponible', 'reclame', 'retourne', 'archive')),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    retourne_le TEXT,
    supprime_le TEXT
);

CREATE TABLE reclamations (
    id INTEGER PRIMARY KEY,
    objet_trouve_id INTEGER NOT NULL REFERENCES objets_trouves(id),
    reclamant_id INTEGER NOT NULL REFERENCES membres_ecole(id),
    examine_par_id INTEGER REFERENCES utilisateurs(id),
    statut TEXT NOT NULL DEFAULT 'en attente'
        CHECK (statut IN ('en attente', 'approuve', 'rejete')),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    examine_le TEXT,
    supprime_le TEXT
);

CREATE TABLE journal_actions (
    id INTEGER PRIMARY KEY,
    utilisateur_id INTEGER REFERENCES utilisateurs(id),
    entite TEXT NOT NULL,
    entite_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE parametres (
    cle TEXT PRIMARY KEY,
    valeur TEXT NOT NULL
);

CREATE INDEX idx_membres_utilisateur
    ON membres_ecole(utilisateur_id);

CREATE INDEX idx_objets_liste
    ON objets_trouves(statut, categorie_id, lieu_id, trouve_le);

CREATE INDEX idx_objets_declarant
    ON objets_trouves(declare_par_id);

CREATE INDEX idx_reclamations_objet_statut
    ON reclamations(objet_trouve_id, statut);

CREATE INDEX idx_reclamations_reclamant
    ON reclamations(reclamant_id, cree_le);

-- Un seul demandeur peut avoir une réclamation approuvée par objet.
CREATE UNIQUE INDEX uq_reclamation_approuvee_par_objet
    ON reclamations(objet_trouve_id)
    WHERE statut = 'approuve' AND supprime_le IS NULL;
