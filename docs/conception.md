# Conception — Lost and Found

## Périmètre et hypothèses
Le cahier des charges Lost and Found (décembre 2026) et le suivi du binôme sont les références. User, Customer, Category, Product, Order et OrderLine sont conservés. Customer est distinct de User pour permettre un annuaire de personnes sans compte, mais seules les personnes connectées peuvent déclarer ou réclamer dans cette version. Un compte correspond à une seule personne. Les lieux sont normalisés pour répondre au tableau de droits du suivi.

Le visiteur ne voit que catégorie, lieu et date, jamais le titre précis, la description ni les personnes. Un utilisateur connecté voit les titres publics; les descriptions confidentielles sont accessibles au déclarant et au personnel. Le compte créé est toujours utilisateur. Le gestionnaire valide la preuve et confirme la restitution physique. Une demande peut concerner plusieurs objets; la décision s'applique à toutes les lignes, sans restitution partielle. Plusieurs demandes concurrentes peuvent être en attente, mais une seule peut réserver un objet. Les demandes concurrentes restent en attente et le gestionnaire doit les refuser ou le demandeur modifier ses objets. Pas de déclaration distincte d'objet perdu : la réclamation représente le besoin du propriétaire. Pas de photo, ni de durée automatique de conservation sans décision de l'établissement.

## MCD / MLD
Voir `schema.svg` et `schema.mmd`. Le SQL constitue le MPD complet (types, contraintes, index). FK = clé étrangère, PK = clé primaire, UQ = unique. Les identifiants entiers sont générés par SQLite.

- Customer (0,1) — User (1,1) : un compte a exactement une personne.
- Customer (0,N) — Product (1,1) : une personne déclare des objets.
- Category (0,N) — Product (1,1) : une catégorie classe des objets.
- Location (0,N) — Product (1,1) : un lieu identifie la découverte.
- Customer (0,N) — Order (1,1) : une personne fait des demandes.
- Order (1,N) — OrderLine (1,1) ; Product (0,N) — OrderLine (1,1). La PK composée empêche les doublons. Le minimum d'une ligne est contrôlé par le service transactionnel du contrôleur.
- User (0,N) — Order (0,1) : un membre du personnel peut traiter une demande.
- User (0,N) — AuditLog (0,1) : journal des actions métier.
- Settings : clé/valeur des paramètres globaux.

## Règles métier
Objet : available → reserved → returned. Une annulation d'approbation libère les objets. Demande : pending → approved → returned ou pending/approved → rejected. Les mises à jour de toutes les lignes sont atomiques via BEGIN IMMEDIATE : si un objet n'est plus disponible, toute l'approbation est annulée. L'objet n'est supprimable que s'il est disponible et sans demande active. Suppression logique par deleted_at, restauration par NULL; les identifiants et références sont conservés. Les catégories et lieux associés à des objets actifs ne sont pas supprimables. Les comptes sont désactivés plutôt que supprimés. Une personne liée à un compte ou à une fiche ne peut pas être supprimée.

## Architecture
Navigateur → public/index.php → app/routes.php (Flight) → AppController → Database/PDO → SQLite. La réponse HTML est produite par app/Views/layout.php. Le contrôleur contient les règles métier et les requêtes préparées dans cette version minimaliste. Une évolution possible est d'extraire ProductRepository, ClaimService et des contrôleurs séparés; ces classes ne sont pas présentes. Les actions modifiant la base sont POST et les pages GET. CSRF et nonce de formulaire, vérification de rôle et de propriétaire côté serveur, échappement HTML et PRG (POST/Redirect/GET) sont utilisés.

## Rôles
Visiteur : accueil public, inscription/connexion. Utilisateur : objets, déclarations propres, réclamations propres, profil. Gestionnaire : toutes les déclarations et demandes, annuaire, catégories, lieux, corbeille, journal. Administrateur : gestionnaire + comptes, rôles, paramètres.

## Limites et décisions à confirmer
Le niveau 3 n'est pas intégral : récupération par email non implémentée; pas de serveur SMTP configuré. Le journal couvre les mutations métier principales, mais pas toutes les connexions ni tous les événements; les demandes ne disposent pas d'une corbeille dédiée. Les notes de recherche ci-jointes sont des propositions car la liste originale des pistes n'a pas été jointe. Les maquettes sont des wireframes, pas des captures d'une application exécutée. Les tests sont volontairement reportés. Ce projet n'est pas validé pour une mise en production (limitation des tentatives de connexion, politique de conservation, HTTPS et validation de l'établissement à prévoir).
