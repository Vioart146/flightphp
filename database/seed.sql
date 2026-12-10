INSERT INTO utilisateurs (id, courriel, mot_de_passe_hash, role) VALUES
    (1, 'admin@example.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'administrateur'),
    (2, 'gestionnaire@example.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'gestionnaire'),
    (3, 'etudiant@example.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'utilisateur');

INSERT INTO membres_ecole (id, utilisateur_id, prenom, nom, type_membre) VALUES
    (1, 1, 'Admin', 'Démo', 'surveillant'),
    (2, 2, 'Gestionnaire', 'Démo', 'surveillant'),
    (3, 3, 'Élève', 'Démo', 'etudiant'),
    (4, NULL, 'Personnel', 'Entretien', 'nettoyeur'),
    (5, NULL, 'Professeur', 'Démo', 'professeur');

INSERT INTO categories (id, nom) VALUES
    (1, 'Électronique'),
    (2, 'Fournitures'),
    (3, 'Vêtements'),
    (4, 'Autres');

INSERT INTO lieux (id, nom) VALUES
    (1, 'Bibliothèque'),
    (2, 'Salle informatique'),
    (3, 'Cour'),
    (4, 'Accueil');

INSERT INTO objets_trouves (
    id, categorie_id, lieu_id, declare_par_id, titre, description,
    trouve_le, statut, retourne_le
) VALUES
    (1, 1, 2, 5, 'Clé USB', 'Couleur et inscription à vérifier.', date('now'), 'disponible', NULL),
    (2, 2, 1, 4, 'Calculatrice', 'Marque et modèle à vérifier.', date('now'), 'reclame', NULL),
    (3, 3, 3, 2, 'Veste', 'Taille et signe distinctif à vérifier.', date('now'), 'retourne', CURRENT_TIMESTAMP);

INSERT INTO reclamations (
    id, objet_trouve_id, reclamant_id, examine_par_id, statut, examine_le
) VALUES
    (1, 1, 3, NULL, 'en attente', NULL),
    (2, 2, 3, 2, 'approuve', CURRENT_TIMESTAMP),
    (3, 3, 3, 2, 'approuve', CURRENT_TIMESTAMP);

INSERT INTO parametres (cle, valeur) VALUES
    ('nom_ecole', 'Établissement scolaire'),
    ('instructions', 'Décrivez les signes distinctifs de votre objet. Présentez une preuve au gestionnaire lors de la restitution.');
