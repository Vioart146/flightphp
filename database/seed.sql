-- Mot de passe commun des comptes de démonstration : Demo2026!
INSERT INTO users (id, email, password_hash, role) VALUES
    (1, 'admin@example.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'administrateur'),
    (2, 'manager@example.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'gestionnaire'),
    (3, 'student@example.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'utilisateur');

INSERT INTO school_members (id, user_id, first_name, last_name, member_type) VALUES
    (1, 1, 'Admin', 'Démo', 'surveillant'),
    (2, 2, 'Gestionnaire', 'Démo', 'surveillant'),
    (3, 3, 'Élève', 'Démo', 'etudiant'),
    (4, NULL, 'Personnel', 'Entretien', 'nettoyeur'),
    (5, NULL, 'Professeur', 'Démo', 'professeur');

INSERT INTO categories (id, name) VALUES
    (1, 'Électronique'),
    (2, 'Fournitures'),
    (3, 'Vêtements'),
    (4, 'Autres');

INSERT INTO locations (id, name) VALUES
    (1, 'Bibliothèque'),
    (2, 'Salle informatique'),
    (3, 'Cour'),
    (4, 'Accueil');

INSERT INTO found_items (
    id, category_id, location_id, reported_by_id, title, description,
    found_at, status, returned_at
) VALUES
    (1, 1, 2, 5, 'Clé USB', 'Couleur et inscription à vérifier.', date('now'), 'disponible', NULL),
    (2, 2, 1, 4, 'Calculatrice', 'Marque et modèle à vérifier.', date('now'), 'reclame', NULL),
    (3, 3, 3, 2, 'Veste', 'Taille et signe distinctif à vérifier.', date('now'), 'retourne', CURRENT_TIMESTAMP);

INSERT INTO claims (
    id, found_item_id, claimant_id, reviewed_by_id, status, reviewed_at
) VALUES
    (1, 1, 3, NULL, 'en attente', NULL),
    (2, 2, 3, 2, 'approuve', CURRENT_TIMESTAMP),
    (3, 3, 3, 2, 'approuve', CURRENT_TIMESTAMP);
