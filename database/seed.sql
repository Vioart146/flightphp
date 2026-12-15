INSERT INTO utilisateurs (id, courriel, mot_de_passe_hash, role_utilisateur) VALUES
    (1, 'admin@papeterie.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'administrateur'),
    (2, 'gestionnaire@papeterie.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'gestionnaire'),
    (3, 'client@papeterie.test', '$2y$12$qNhQwpeyZw7yEQyoqqZVHenbRt1MoZeexvD1UMoOg9iTK1Xbw/8p.', 'utilisateur');

INSERT INTO clients (id, utilisateur_id, prenom, nom, courriel, telephone, adresse) VALUES
    (1, 3, 'Miora', 'Rasolofoniaina', 'client@papeterie.test', '0340000001', 'Antananarivo'),
    (2, NULL, 'Toky', 'Andriamihaja', 'toky@papeterie.test', '0340000002', 'Antananarivo');

INSERT INTO categories (id, nom, description_categorie) VALUES
    (1, 'Cahiers et papiers', 'Cahiers, blocs et feuilles de papier'),
    (2, 'Écriture', 'Stylos, crayons et marqueurs'),
    (3, 'Dessin et loisirs créatifs', 'Matériel de dessin et de création'),
    (4, 'Rangement et accessoires', 'Classeurs, trousses et accessoires');

INSERT INTO produits (id, categorie_id, nom, description_produit, prix, stock) VALUES
    (1, 1, 'Cahier grand format', 'Cahier 96 pages, grands carreaux.', 6500, 40),
    (2, 1, 'Bloc de feuilles A4', 'Bloc de 100 feuilles blanches.', 9000, 25),
    (3, 2, 'Stylo bleu', 'Stylo à bille, pointe moyenne.', 1500, 100),
    (4, 2, 'Crayon à papier HB', 'Crayon graphite avec gomme.', 1200, 80),
    (5, 3, 'Boîte de crayons de couleur', 'Boîte de 12 couleurs.', 8500, 18),
    (6, 4, 'Classeur A4', 'Classeur à deux anneaux.', 7000, 20);

INSERT INTO fournisseurs (id, nom, coordonnees) VALUES
    (1, 'Grossiste Papier Mada', 'contact@grossiste-papier.test · 020 22 000 01 · Antananarivo');

INSERT INTO achats (id, fournisseur_id, statut) VALUES
    (1, 1, 'ordered');

INSERT INTO lignes_achat (achat_id, produit_id, quantite, cout_unitaire) VALUES
    (1, 1, 20, 4800),
    (1, 2, 15, 6800);

INSERT INTO commandes (id, client_id, statut) VALUES
    (1, 1, 'validated'),
    (2, 2, 'draft');

INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire) VALUES
    (1, 1, 2, 6500),
    (1, 3, 5, 1500),
    (2, 2, 1, 9000);

INSERT INTO parametres (cle, valeur) VALUES
    ('nom_magasin', 'Papeterie'),
    ('devise', 'MGA'),
    ('instructions', 'Les commandes validées sont préparées par le gestionnaire.');
