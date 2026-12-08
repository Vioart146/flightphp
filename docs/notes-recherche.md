# Notes de recherche — propositions de pistes
La liste des pistes du cahier des charges de référence n'est pas fournie. Ces notes couvrent les principaux thèmes techniques identifiables; à aligner avec les questions exactes de l'enseignant.

## Routage et microframework
Flight associe les méthodes HTTP et URL à des fonctions ou contrôleurs. Son installation minimale laisse le binôme définir une structure MVC simple. Cela réduit la configuration et permet de suivre le chemin d'une requête.
Source : https://docs.flightphp.com/en/v3/learn/routing

## SQLite et intégrité
SQLite conserve les données dans un fichier local. Les clés étrangères relient les objets aux catégories, lieux et personnes. Elles sont activées sur chaque connexion; une transaction protège les mises à jour groupées.
Source : https://www.sqlite.org/foreignkeys.html

## PDO et injection SQL
PDO prépare les requêtes et lie les valeurs séparément du SQL. Les noms de tables et tris dynamiques viennent de listes autorisées. Cela évite de concaténer directement des entrées utilisateur dans les requêtes.
Source : https://www.php.net/manual/en/pdo.prepare.php

## Authentification
Le mot de passe est stocké sous forme hachée avec password_hash et comparé par password_verify. L'identifiant de session est régénéré après la connexion. Le compte créé ne choisit jamais son rôle.
Source : https://www.php.net/manual/en/function.password-hash.php

## Autorisation
Un menu caché ne suffit pas à interdire une action. Le serveur vérifie le rôle et le propriétaire à chaque accès protégé. Les réclamations d'autrui ne sont accessibles qu'au personnel autorisé.
Source : https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html

## CSRF et doubles envois
Un jeton de session est inclus dans les formulaires POST et comparé côté serveur. Un nonce à usage unique, un bouton désactivé après envoi et une redirection après traitement limitent les doubles soumissions. Le contrôle côté serveur reste indispensable.
Source : https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html

## Interface et accessibilité
Les formulaires ont des libellés, les erreurs sont exprimées par du texte et les éléments interactifs disposent d'un focus visible. Les couleurs vert foncé et clair sont un choix esthétique; les dimensions CSS sont des hypothèses de maquette, pas des normes de performance. La conformité WCAG n'a pas été mesurée.
Source : https://www.w3.org/WAI/standards-guidelines/wcag/

## Confidentialité
Les informations publiques sont réduites aux données nécessaires à la recherche. La preuve de propriété et la description détaillée restent confidentielles. La conservation, les photos et la vérification d'identité doivent être confirmées par l'établissement.
Source : cahier des charges Lost and Found, sections 3 et 6; https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html
