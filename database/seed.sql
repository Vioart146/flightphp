INSERT INTO customers(id,first_name,last_name) VALUES (1,'Admin','Démo'),(2,'Gestionnaire','Démo'),(3,'Élève','Démo'),(4,'Personne','Exemple');
INSERT INTO users(id,customer_id,email,password_hash,role) VALUES (1,1,'admin@example.test','$2y$12$R1v./S8D1pzv76eU95K0s.VJ3NKw5Bfiu9Fv5DcF0O/NNmTkXijxO','admin'),(2,2,'manager@example.test','$2y$12$R1v./S8D1pzv76eU95K0s.VJ3NKw5Bfiu9Fv5DcF0O/NNmTkXijxO','manager'),(3,3,'user@example.test','$2y$12$R1v./S8D1pzv76eU95K0s.VJ3NKw5Bfiu9Fv5DcF0O/NNmTkXijxO','user');
INSERT INTO categories(name) VALUES ('Électronique'),('Fournitures'),('Vêtements'),('Autres');
INSERT INTO locations(name) VALUES ('Bibliothèque'),('Salle informatique'),('Cour'),('Accueil');
INSERT INTO products(customer_id,category_id,location_id,title,description,found_date) VALUES (3,1,2,'Clé USB','Couleur et inscription à vérifier',date('now')),(2,2,1,'Calculatrice','Marque et modèle à vérifier',date('now')),(3,3,3,'Veste','Taille et signe distinctif à vérifier',date('now'));
INSERT INTO orders(customer_id,proof) VALUES (3,'Je peux préciser la marque et le modèle de la calculatrice.');
INSERT INTO order_lines VALUES (1,2);
INSERT INTO settings VALUES ('school_name','Établissement scolaire'),('instructions','Décrivez les signes distinctifs de votre objet. Présentez une preuve au gestionnaire lors de la restitution.');
