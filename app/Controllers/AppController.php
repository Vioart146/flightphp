<?php
namespace App\Controllers;

use DomainException;
use PDO;

final class AppController
{
    private ?array $u;

    private const ROLES = [
        'utilisateur' => 'user',
        'gestionnaire' => 'manager',
        'administrateur' => 'admin',
    ];

    private const ITEM_STATUSES = [
        'disponible' => 'Disponible',
        'reclame' => 'Réclamé',
        'retourne' => 'Retourné',
        'archive' => 'Archivé',
    ];

    private const CLAIM_STATUSES = [
        'en attente' => 'En attente',
        'approuve' => 'Approuvée',
        'rejete' => 'Rejetée',
    ];

    private const DIRECTORIES = [
        'customers' => ['table' => 'membres_ecole', 'label' => 'Membres', 'fields' => ['prenom', 'nom', 'type_membre']],
        'categories' => ['table' => 'categories', 'label' => 'Catégories', 'fields' => ['nom']],
        'locations' => ['table' => 'lieux', 'label' => 'Lieux', 'fields' => ['nom']],
    ];

    public function __construct(private PDO $db)
    {
        $this->u = $this->one(
            "SELECT u.id, u.courriel AS email, u.mot_de_passe_hash AS password_hash,
                    CASE u.role WHEN 'administrateur' THEN 'admin'
                                WHEN 'gestionnaire' THEN 'manager' ELSE 'user' END AS role,
                    m.id AS member_id, m.prenom AS first_name, m.nom AS last_name
             FROM utilisateurs u
             LEFT JOIN membres_ecole m ON m.utilisateur_id = u.id AND m.supprime_le IS NULL
             WHERE u.id = ? AND u.actif = 1",
            [$_SESSION['uid'] ?? 0]
        );
    }

    private function q(string $sql, array $args = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    private function all(string $sql, array $args = []): array
    {
        return $this->q($sql, $args)->fetchAll();
    }

    private function one(string $sql, array $args = []): ?array
    {
        return $this->q($sql, $args)->fetch() ?: null;
    }

    private function post(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    private function val(string $key, string $default = ''): string
    {
        return trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
    }

    private function get(string $key, string $default = ''): string
    {
        return trim(is_string($_GET[$key] ?? null) ? $_GET[$key] : $default);
    }

    private function staff(): bool
    {
        return in_array($this->u['role'] ?? '', ['manager', 'admin'], true);
    }

    private function guard(string $role = 'user'): void
    {
        if (!$this->u) {
            $this->go('/login');
        }
        if (($role === 'manager' && !$this->staff()) || ($role === 'admin' && $this->u['role'] !== 'admin')) {
            $this->error(403, 'Accès refusé.');
            exit;
        }
    }

    private function own(array $row, string $memberKey = 'reclamant_id'): void
    {
        if (!$this->staff() && (int) $row[$memberKey] !== (int) ($this->u['member_id'] ?? 0)) {
            $this->error(403, 'Accès refusé.');
            exit;
        }
    }

    // 404 pour un identifiant inexistant
    private function find(string $table, int $id): array
    {
        $allowed = ['utilisateurs', 'membres_ecole', 'categories', 'lieux', 'objets_trouves', 'reclamations'];
        if (!in_array($table, $allowed, true)) {
            throw new \LogicException('Table non autorisée.');
        }
        $row = $this->one("SELECT * FROM {$table} WHERE id = ?", [$id]);
        if (!$row) {
            $this->error(404, 'Fiche introuvable.');
            exit;
        }
        return $row;
    }

    private function go(string $url, ?string $message = null): never
    {
        if ($message !== null) {
            $_SESSION['flash'] = $message;
        }
        header('Location: ' . $url, true, 303);
        exit;
    }

    private function csrf(): void
    {
        if (!hash_equals($_SESSION['csrf'] ?? '!', $this->val('_csrf'))) {
            $this->error(403, 'Formulaire expiré.');
            exit;
        }
        $nonce = $this->val('_nonce');
        if ($nonce === '' || isset($_SESSION['used'][$nonce])) {
            $this->error(409, 'Formulaire déjà envoyé.');
            exit;
        }
        $_SESSION['used'][$nonce] = true;
        if (count($_SESSION['used']) > 200) {
            array_shift($_SESSION['used']);
        }
    }

    private function audit(string $entity, int $id, string $action): void
    {
        $this->q(
            'INSERT INTO journal_actions (utilisateur_id, entite, entite_id, action) VALUES (?, ?, ?, ?)',
            [$this->u['id'] ?? null, $entity, $id, $action]
        );
    }

    private function tx(callable $callback): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $callback();
            $this->db->exec('COMMIT');
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->exec('ROLLBACK');
            }
            throw $error;
        }
    }

    private function requireValue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new DomainException($message);
        }
    }

    private function view(string $title, string $kind, array $data = []): void
    {
        $u = $this->u;
        $staff = $this->staff();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $csrf = $_SESSION['csrf'];
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/layout.php';
    }

    public function error(int $code, string $message): void
    {
        http_response_code($code);
        $this->view((string) $code, 'error', compact('message'));
    }

    private function form(string $title, array $fields, callable $handler, string $back, array $initial = []): void
    {
        $error = null;
        $values = $initial;
        if ($this->post()) {
            $this->csrf();
            $values = $_POST;
            try {
                $handler();
            } catch (DomainException $exception) {
                $error = $exception->getMessage();
            } catch (\PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Enregistrement impossible : vérifiez les données saisies.';
            }
        }
        $this->view($title, 'form', compact('fields', 'values', 'error', 'back'));
    }

    private function field(string $name, string $label, string $type = 'text', array $options = []): array
    {
        return compact('name', 'label', 'type', 'options');
    }

    private function options(string $table): array
    {
        $allowed = ['categories' => ['categories', 'nom'], 'locations' => ['lieux', 'nom']];
        if (!isset($allowed[$table])) {
            return [];
        }
        [$source, $column] = $allowed[$table];
        return array_column($this->all("SELECT id, {$column} FROM {$source} WHERE supprime_le IS NULL ORDER BY {$column}"), $column, 'id');
    }

    // Pagination
    private function listing(string $title, string $sql, array $args, array $columns, string $base, ?string $new = null, array $filters = []): void
    {
        $page = max(1, min(100000, (int) $this->get('page', '1')));
        $total = (int) $this->q("SELECT COUNT(*) FROM ({$sql})", $args)->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($page, $pages);
        $rows = $this->all($sql . ' LIMIT 10 OFFSET ' . (($page - 1) * 10), $args);
        $this->view($title, 'list', compact('rows', 'columns', 'base', 'new', 'filters', 'page', 'pages', 'total'));
    }

    public function home(): void
    {
        $rows = $this->all(
            "SELECT o.id, c.nom AS category, l.nom AS location, o.trouve_le AS found_date
             FROM objets_trouves o JOIN categories c ON c.id = o.categorie_id
             JOIN lieux l ON l.id = o.lieu_id
             WHERE o.supprime_le IS NULL AND o.statut = 'disponible'
             ORDER BY o.id DESC LIMIT 12"
        );
        $settings = array_column($this->all('SELECT cle, valeur FROM parametres'), 'valeur', 'cle');
        $school = $settings['nom_ecole'] ?? 'Établissement scolaire';
        $instructions = $settings['instructions'] ?? 'Adressez-vous à un gestionnaire pour réclamer un objet.';
        $this->view('Objets retrouvés', 'home', compact('rows', 'instructions', 'school'));
    }

    public function login(): void
    {
        if ($this->u) {
            $this->go('/dashboard');
        }
        $this->form('Connexion', [$this->field('email', 'Courriel', 'email'), $this->field('password', 'Mot de passe', 'password')], function (): void {
            $user = $this->one('SELECT * FROM utilisateurs WHERE courriel = ? AND actif = 1', [$this->val('email')]);
            $password = $_POST['password'] ?? null;
            $this->requireValue($user && is_string($password) && password_verify($password, $user['mot_de_passe_hash']), 'Identifiants incorrects.');
            session_regenerate_id(true);
            $_SESSION['uid'] = $user['id'];
            unset($_SESSION['csrf'], $_SESSION['used']);
            $this->go('/dashboard', 'Connexion réussie.');
        }, '/');
    }

    public function register(): void
    {
        if ($this->u) {
            $this->go('/dashboard');
        }
        $memberTypes = ['etudiant' => 'Étudiant', 'professeur' => 'Professeur', 'nettoyeur' => 'Personnel d’entretien', 'surveillant' => 'Surveillant'];
        $this->form('Inscription', [
            $this->field('first_name', 'Prénom'),
            $this->field('last_name', 'Nom'),
            $this->field('member_type', 'Type de membre', 'select', $memberTypes),
            $this->field('email', 'Courriel', 'email'),
            $this->field('password', 'Mot de passe', 'password'),
        ], function () use ($memberTypes): void {
            $first = $this->val('first_name');
            $last = $this->val('last_name');
            $email = $this->val('email');
            $type = $this->val('member_type');
            $password = $_POST['password'] ?? null;
            $this->requireValue($first !== '' && $last !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && isset($memberTypes[$type]) && is_string($password) && strlen($password) >= 10, 'Vérifiez votre nom, votre type de membre, votre courriel et votre mot de passe (10 caractères minimum).');
            $this->tx(function () use ($first, $last, $email, $type, $password): void {
                // Le rôle est fixé côté serveur : le formulaire ne reçoit jamais un rôle administratif.
                $this->q("INSERT INTO utilisateurs (courriel, mot_de_passe_hash, role) VALUES (?, ?, 'utilisateur')", [$email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) $this->db->lastInsertId();
                $this->q('INSERT INTO membres_ecole (utilisateur_id, prenom, nom, type_membre) VALUES (?, ?, ?, ?)', [$userId, $first, $last, $type]);
            });
            $this->go('/login', 'Compte créé.');
        }, '/');
    }

    public function logout(): void
    {
        $this->guard();
        $this->csrf();
        $_SESSION = [];
        session_destroy();
        $this->go('/');
    }

    public function dashboard(): void
    {
        $this->guard();
        $from = $this->get('from', date('Y-m-01'));
        $to = $this->get('to', date('Y-m-d'));
        $memberFilter = $this->staff() ? '' : ' AND declare_par_id = ' . (int) ($this->u['member_id'] ?? 0);
        $stats = [];
        foreach (['disponible' => 'Disponibles', 'reclame' => 'Réclamés', 'retourne' => 'Restitués'] as $status => $label) {
            $dateColumn = $status === 'retourne' ? 'retourne_le' : 'cree_le';
            $stats[$label] = (int) $this->q("SELECT COUNT(*) FROM objets_trouves WHERE supprime_le IS NULL AND statut = ? AND date({$dateColumn}) BETWEEN ? AND ? {$memberFilter}", [$status, $from, $to])->fetchColumn();
        }
        $claimMemberFilter = $this->staff() ? '' : ' AND reclamant_id = ' . (int) ($this->u['member_id'] ?? 0);
        $stats['Réclamations en attente'] = (int) $this->q("SELECT COUNT(*) FROM reclamations WHERE supprime_le IS NULL AND statut = 'en attente' AND date(cree_le) BETWEEN ? AND ? {$claimMemberFilter}", [$from, $to])->fetchColumn();
        $this->view('Tableau de bord', 'dashboard', compact('stats', 'from', 'to'));
    }

    public function objects(): void
    {
        $this->guard();
        $where = ['1 = 1'];
        $args = [];
        $trash = $this->staff() && $this->get('trash') === '1';
        $where[] = $trash ? 'o.supprime_le IS NOT NULL' : 'o.supprime_le IS NULL';
        foreach (['category_id' => 'categorie_id', 'location_id' => 'lieu_id', 'status' => 'statut'] as $requestKey => $column) {
            if ($this->get($requestKey) !== '') {
                $where[] = "o.{$column} = ?";
                $args[] = $this->get($requestKey);
            }
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if ($this->get($key) !== '') {
                $where[] = "o.trouve_le {$operator} ?";
                $args[] = $this->get($key);
            }
        }
        if ($this->get('q') !== '') {
            $where[] = 'o.titre LIKE ?';
            $args[] = '%' . $this->get('q') . '%';
        }
        $sort = ['recent' => 'o.trouve_le DESC, o.id DESC', 'old' => 'o.trouve_le ASC, o.id ASC', 'name' => 'o.titre ASC, o.id ASC'][$this->get('sort')] ?? 'o.id DESC';
        $sql = 'SELECT o.id, o.titre AS title, c.nom AS category, l.nom AS location, o.trouve_le AS found_date, o.statut AS status FROM objets_trouves o JOIN categories c ON c.id = o.categorie_id JOIN lieux l ON l.id = o.lieu_id WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $sort;
        $filters = [
            $this->field('q', 'Recherche'),
            $this->field('category_id', 'Catégorie', 'select', $this->options('categories')),
            $this->field('location_id', 'Lieu', 'select', $this->options('locations')),
            $this->field('status', 'Statut', 'select', self::ITEM_STATUSES),
            $this->field('from', 'Du', 'date'),
            $this->field('to', 'Au', 'date'),
            $this->field('sort', 'Tri', 'select', ['recent' => 'Récent', 'old' => 'Ancien', 'name' => 'Nom']),
        ];
        if ($this->staff()) {
            $filters[] = $this->field('trash', 'Corbeille', 'select', ['1' => 'Fiches supprimées']);
        }
        $this->listing('Objets trouvés', $sql, $args, ['title' => 'Objet', 'category' => 'Catégorie', 'location' => 'Lieu', 'found_date' => 'Date', 'status' => 'Statut'], '/objects', '/objects/new', $filters);
    }

    public function objectDetail(int $id): void
    {
        $this->guard();
        $row = $this->find('objets_trouves', $id);
        if ($row['supprime_le'] && !$this->staff()) {
            $this->error(404, 'Fiche introuvable.');
            return;
        }
        $canEdit = $this->staff() || (int) $row['declare_par_id'] === (int) ($this->u['member_id'] ?? 0);
        $category = $this->find('categories', (int) $row['categorie_id']);
        $location = $this->find('lieux', (int) $row['lieu_id']);
        $data = ['Objet' => $row['titre'], 'Catégorie' => $category['nom'], 'Lieu' => $location['nom'], 'Date' => $row['trouve_le'], 'Statut' => $row['statut']];
        if ($canEdit) {
            $data['Description confidentielle'] = $row['description'];
        }
        $links = [];
        $buttons = [];
        if (!$row['supprime_le'] && $row['statut'] === 'disponible') {
            $links['Réclamer'] = '/claims/new?object=' . $id;
            if ($canEdit) {
                $links['Modifier'] = "/objects/{$id}/edit";
            }
        }
        if ($this->staff()) {
            $action = $row['supprime_le'] ? 'restore' : 'delete';
            $buttons[] = ['url' => "/objects/{$id}/{$action}", 'label' => $action === 'restore' ? 'Restaurer' : 'Supprimer'];
        }
        $this->view('Fiche objet', 'detail', compact('data', 'links', 'buttons') + ['back' => '/objects']);
    }

    public function objectForm(?int $id = null): void
    {
        $this->guard();
        $row = $id ? $this->find('objets_trouves', $id) : [];
        if ($id && ((int) $row['declare_par_id'] !== (int) ($this->u['member_id'] ?? 0) && !$this->staff())) {
            $this->error(403, 'Accès refusé.');
            return;
        }
        if ($id && ($row['supprime_le'] || $row['statut'] !== 'disponible')) {
            $this->error(409, 'Objet non modifiable.');
            return;
        }
        $fields = [$this->field('title', 'Nom public (sans signe distinctif)'), $this->field('description', 'Description confidentielle', 'textarea'), $this->field('category_id', 'Catégorie', 'select', $this->options('categories')), $this->field('location_id', 'Lieu', 'select', $this->options('locations')), $this->field('found_date', 'Date de découverte', 'date')];
        $initial = $id ? ['title' => $row['titre'], 'description' => $row['description'], 'category_id' => $row['categorie_id'], 'location_id' => $row['lieu_id'], 'found_date' => $row['trouve_le']] : ['found_date' => date('Y-m-d')];
        $this->form($id ? 'Modifier objet' : 'Déclarer objet', $fields, function () use ($id): void {
            $title = $this->val('title');
            $description = $this->val('description');
            $date = $this->val('found_date');
            $categoryId = (int) $this->val('category_id');
            $locationId = (int) $this->val('location_id');
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $this->requireValue($title !== '' && $description !== '' && $parsedDate && $parsedDate->format('Y-m-d') === $date && $date <= date('Y-m-d') && isset($this->options('categories')[$categoryId], $this->options('locations')[$locationId]), 'Vérifiez les champs et la date de découverte.');
            $this->tx(function () use ($id, $title, $description, $date, $categoryId, $locationId): void {
                if ($id) {
                    $updated = $this->q("UPDATE objets_trouves SET titre = ?, description = ?, trouve_le = ?, categorie_id = ?, lieu_id = ? WHERE id = ? AND statut = 'disponible' AND supprime_le IS NULL", [$title, $description, $date, $categoryId, $locationId, $id])->rowCount();
                    $this->requireValue($updated > 0, 'Objet non modifiable.');
                    $this->audit('objets_trouves', $id, 'modification');
                } else {
                    $this->requireValue(isset($this->u['member_id']), 'Ce compte doit être associé à un membre de l’établissement pour déclarer un objet.');
                    $this->q('INSERT INTO objets_trouves (titre, description, trouve_le, categorie_id, lieu_id, declare_par_id) VALUES (?, ?, ?, ?, ?, ?)', [$title, $description, $date, $categoryId, $locationId, $this->u['member_id']]);
                    $newId = (int) $this->db->lastInsertId();
                    $this->audit('objets_trouves', $newId, 'création');
                }
            });
            $this->go($id ? '/objects/' . $id : '/objects', 'Objet enregistré.');
        }, '/objects', $initial);
    }

    public function objectState(int $id, string $action): void
    {
        $this->guard('manager');
        $this->csrf();
        try {
            $this->tx(function () use ($id, $action): void {
                $row = $this->find('objets_trouves', $id);
                if ($action === 'delete') {
                    $hasClaims = $this->one("SELECT id FROM reclamations WHERE objet_trouve_id = ? AND statut IN ('en attente', 'approuve') AND supprime_le IS NULL", [$id]);
                    $this->requireValue($row['statut'] === 'disponible' && !$row['supprime_le'] && !$hasClaims, 'L’objet a une réclamation active ou n’est pas disponible.');
                    $this->q('UPDATE objets_trouves SET supprime_le = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
                } elseif ($action === 'restore') {
                    $this->requireValue((bool) $row['supprime_le'], 'L’objet n’est pas dans la corbeille.');
                    $this->q('UPDATE objets_trouves SET supprime_le = NULL WHERE id = ?', [$id]);
                } else {
                    $this->error(404, 'Action inconnue.');
                    return;
                }
                $this->audit('objets_trouves', $id, $action);
            });
            $this->go('/objects', 'État de l’objet modifié.');
        } catch (DomainException $exception) {
            $this->go('/objects/' . $id, $exception->getMessage());
        }
    }

    public function claims(): void
    {
        $this->guard();
        $where = ['r.supprime_le IS NULL'];
        $args = [];
        if (!$this->staff()) {
            $where[] = 'r.reclamant_id = ?';
            $args[] = $this->u['member_id'] ?? 0;
        }
        if ($this->get('status') !== '') {
            $where[] = 'r.statut = ?';
            $args[] = $this->get('status');
        }
        if ($this->get('q') !== '') {
            $where[] = 'CAST(r.id AS TEXT) LIKE ?';
            $args[] = '%' . $this->get('q') . '%';
        }
        $sql = 'SELECT r.id, r.statut AS status, r.cree_le AS created_at, o.titre AS item FROM reclamations r JOIN objets_trouves o ON o.id = r.objet_trouve_id WHERE ' . implode(' AND ', $where) . ' ORDER BY r.id DESC';
        $this->listing('Réclamations', $sql, $args, ['id' => 'N°', 'item' => 'Objet', 'status' => 'Statut', 'created_at' => 'Création'], '/claims', '/claims/new', [$this->field('q', 'Numéro'), $this->field('status', 'Statut', 'select', self::CLAIM_STATUSES)]);
    }

    public function claimDetail(int $id): void
    {
        $this->guard();
        $row = $this->find('reclamations', $id);
        $this->own($row);
        if ($row['supprime_le']) {
            $this->error(404, 'Réclamation introuvable.');
            return;
        }
        $item = $this->find('objets_trouves', (int) $row['objet_trouve_id']);
        $claimant = $this->find('membres_ecole', (int) $row['reclamant_id']);
        $data = ['Numéro' => $id, 'Objet' => $item['titre'], 'Demandeur' => $claimant['prenom'] . ' ' . $claimant['nom'], 'Statut' => $row['statut'], 'Date' => $row['cree_le']];
        if ($this->staff()) {
            $data['Description confidentielle'] = $item['description'];
        }
        $links = [];
        $buttons = [];
        if ($row['statut'] === 'en attente' && !$row['supprime_le']) {
            $links['Modifier'] = "/claims/{$id}/edit";
        }
        if ($this->staff() && in_array($row['statut'], ['en attente', 'approuve'], true)) {
            $links['Traiter la réclamation'] = "/claims/{$id}/action";
        }
        $canDelete = ($row['statut'] === 'en attente' && (int) $row['reclamant_id'] === (int) ($this->u['member_id'] ?? 0))
            || ($this->staff() && in_array($row['statut'], ['en attente', 'rejete'], true));
        if ($canDelete && !$row['supprime_le']) {
            $buttons[] = ['url' => "/claims/{$id}/delete", 'label' => 'Supprimer'];
        }
        $this->view('Réclamation', 'detail', compact('data', 'links', 'buttons') + ['back' => '/claims']);
    }

    public function claimForm(?int $id = null): void
    {
        $this->guard();
        $row = $id ? $this->find('reclamations', $id) : [];
        if ($id) {
            $this->own($row);
            if ($row['statut'] !== 'en attente' || $row['supprime_le']) {
                $this->error(409, 'Cette réclamation ne peut plus être modifiée.');
                return;
            }
        }
        $items = $this->all("SELECT id, titre FROM objets_trouves WHERE statut = 'disponible' AND supprime_le IS NULL ORDER BY titre");
        $options = array_column($items, 'titre', 'id');
        $initial = $id ? ['found_item_id' => $row['objet_trouve_id']] : ['found_item_id' => $this->get('object')];
        $fields = [$this->field('found_item_id', 'Objet concerné', 'select', $options)];
        $this->form($id ? 'Modifier la réclamation' : 'Nouvelle réclamation', $fields, function () use ($id): void {
            $itemId = (int) $this->val('found_item_id');
            $this->requireValue((bool) $this->one("SELECT id FROM objets_trouves WHERE id = ? AND statut = 'disponible' AND supprime_le IS NULL", [$itemId]), 'Choisissez un objet disponible.');
            $this->requireValue(isset($this->u['member_id']), 'Ce compte n’est pas lié à un membre de l’établissement.');
            $this->tx(function () use ($id, $itemId): void {
                if ($id) {
                    $this->q("UPDATE reclamations SET objet_trouve_id = ? WHERE id = ? AND statut = 'en attente' AND supprime_le IS NULL", [$itemId, $id]);
                    $claimId = $id;
                } else {
                    $this->q('INSERT INTO reclamations (objet_trouve_id, reclamant_id) VALUES (?, ?)', [$itemId, $this->u['member_id']]);
                    $claimId = (int) $this->db->lastInsertId();
                }
                $this->audit('reclamations', $claimId, $id ? 'modification' : 'création');
            });
            $this->go('/claims', 'Réclamation enregistrée.');
        }, '/claims', $initial);
    }

    public function claimAction(int $id): void
    {
        $this->guard('manager');
        $row = $this->find('reclamations', $id);
        $actions = $row['statut'] === 'en attente' ? ['approuve' => 'Approuver', 'rejete' => 'Refuser'] : ($row['statut'] === 'approuve' ? ['retourne' => 'Confirmer la restitution', 'rejete' => 'Annuler l’approbation'] : []);
        $this->form('Traiter la réclamation', [$this->field('action', 'Décision', 'select', $actions)], function () use ($id): void {
            $action = $this->val('action');
            $this->requireValue(in_array($action, ['approuve', 'rejete', 'retourne'], true), 'Choisissez une décision valide.');
            $this->tx(function () use ($id, $action): void {
                $claim = $this->find('reclamations', $id);
                $itemId = (int) $claim['objet_trouve_id'];
                $this->requireValue(!$claim['supprime_le'], 'Réclamation supprimée.');
                if ($action === 'approuve') {
                    $this->requireValue($claim['statut'] === 'en attente', 'Seule une réclamation en attente peut être approuvée.');
                    $updated = $this->q("UPDATE objets_trouves SET statut = 'reclame' WHERE id = ? AND statut = 'disponible' AND supprime_le IS NULL", [$itemId])->rowCount();
                    $this->requireValue($updated === 1, 'Cet objet n’est plus disponible.');
                    $claimStatus = 'approuve';
                } elseif ($action === 'retourne') {
                    $this->requireValue($claim['statut'] === 'approuve', 'Seule une réclamation approuvée peut être restituée.');
                    $updated = $this->q("UPDATE objets_trouves SET statut = 'retourne', retourne_le = CURRENT_TIMESTAMP WHERE id = ? AND statut = 'reclame'", [$itemId])->rowCount();
                    $this->requireValue($updated === 1, 'L’objet n’est pas en attente de restitution.');
                    $claimStatus = 'approuve';
                } else {
                    $this->requireValue(in_array($claim['statut'], ['en attente', 'approuve'], true), 'Cette réclamation ne peut pas être refusée.');
                    if ($claim['statut'] === 'approuve') {
                        $this->q("UPDATE objets_trouves SET statut = 'disponible' WHERE id = ? AND statut = 'reclame'", [$itemId]);
                    }
                    $claimStatus = 'rejete';
                }
                $this->q('UPDATE reclamations SET statut = ?, examine_par_id = ?, examine_le = CURRENT_TIMESTAMP WHERE id = ?', [$claimStatus, $this->u['id'], $id]);
                $this->audit('reclamations', $id, $action);
            });
            $this->go('/claims/' . $id, 'Décision enregistrée.');
        }, '/claims/' . $id);
    }

    public function claimDelete(int $id): void
    {
        $this->guard();
        $this->csrf();
        try {
            $this->tx(function () use ($id): void {
                $claim = $this->find('reclamations', $id);
                $isOwner = (int) $claim['reclamant_id'] === (int) ($this->u['member_id'] ?? 0);
                $mayDelete = ($claim['statut'] === 'en attente' && ($isOwner || $this->staff()))
                    || ($this->staff() && $claim['statut'] === 'rejete');
                $this->requireValue(!$claim['supprime_le'] && $mayDelete, 'Cette réclamation ne peut pas être supprimée.');
                $this->q('UPDATE reclamations SET supprime_le = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
                $this->audit('reclamations', $id, 'suppression_logique');
            });
            $this->go('/claims', 'Réclamation placée dans la corbeille.');
        } catch (DomainException $exception) {
            $this->go('/claims/' . $id, $exception->getMessage());
        }
    }

    private function directoryConfig(string $type): array
    {
        $this->guard('manager');
        if (!isset(self::DIRECTORIES[$type])) {
            $this->error(404, 'Page introuvable.');
            exit;
        }
        return self::DIRECTORIES[$type];
    }

    // Liste
    public function directory(string $type): void
    {
        $config = $this->directoryConfig($type);
        $trash = $this->get('trash') === '1';
        $where = $trash ? 'supprime_le IS NOT NULL' : 'supprime_le IS NULL';
        $args = [];
        if ($this->get('q') !== '') {
            $column = $type === 'customers' ? "(prenom || ' ' || nom || ' ' || type_membre)" : 'nom';
            $where .= " AND {$column} LIKE ?";
            $args[] = '%' . $this->get('q') . '%';
        }
        $columns = $type === 'customers' ? ['prenom' => 'Prénom', 'nom' => 'Nom', 'type_membre' => 'Type'] : ['nom' => 'Nom'];
        $sql = 'SELECT id, ' . implode(', ', array_keys($columns)) . ' FROM ' . $config['table'] . " WHERE {$where} ORDER BY id DESC";
        $this->listing($config['label'], $sql, $args, $columns, '/' . $type, '/' . $type . '/new', [$this->field('q', 'Recherche'), $this->field('trash', 'Corbeille', 'select', ['1' => 'Fiches supprimées'])]);
    }

    // Detail

    public function directoryDetail(string $type, int $id): void
    {
        $config = $this->directoryConfig($type);
        $row = $this->find($config['table'], $id);
        $data = [];
        foreach ($config['fields'] as $field) {
            $data[match ($field) { 'prenom' => 'Prénom', 'nom' => 'Nom', 'type_membre' => 'Type de membre', default => $field }] = $row[$field];
        }
        $links = $row['supprime_le'] ? [] : ['Modifier' => "/{$type}/{$id}/edit"];
        $this->view($config['label'], 'detail', compact('data', 'links') + ['buttons' => [['url' => "/{$type}/{$id}/state", 'label' => $row['supprime_le'] ? 'Restaurer' : 'Supprimer']], 'back' => '/' . $type]);
    }

    // Creation avec validation serveur
    // modification
    public function directoryForm(string $type, ?int $id = null): void
    {
        $config = $this->directoryConfig($type);
        $row = $id ? $this->find($config['table'], $id) : [];
        if ($id && $row['supprime_le']) {
            $this->error(409, 'Fiche supprimée.');
            return;
        }
        $fields = [];
        if ($type === 'customers') {
            $fields = [$this->field('prenom', 'Prénom'), $this->field('nom', 'Nom'), $this->field('type_membre', 'Type de membre', 'select', ['etudiant' => 'Étudiant', 'professeur' => 'Professeur', 'nettoyeur' => 'Personnel d’entretien', 'surveillant' => 'Surveillant'])];
        } else {
            $fields = [$this->field('nom', 'Nom')];
        }
        $initial = [];
        foreach ($config['fields'] as $field) {
            $initial[$field] = $row[$field] ?? '';
        }
        $this->form(($id ? 'Modifier — ' : 'Créer — ') . $config['label'], $fields, function () use ($type, $config, $id): void {
            $values = [];
            foreach ($config['fields'] as $field) {
                $values[$field] = $this->val($field);
                $this->requireValue($values[$field] !== '', 'Tous les champs sont obligatoires.');
            }
            if ($type === 'customers') {
                $this->requireValue(in_array($values['type_membre'], ['etudiant', 'professeur', 'nettoyeur', 'surveillant'], true), 'Type de membre invalide.');
            }
            $this->tx(function () use ($type, $config, $id, $values): void {
                if ($id) {
                    $assignments = implode(' = ?, ', $config['fields']) . ' = ?';
                    $this->q('UPDATE ' . $config['table'] . " SET {$assignments} WHERE id = ? AND supprime_le IS NULL", [...array_values($values), $id]);
                    $recordId = $id;
                    $action = 'modification';
                } else {
                    $columns = implode(', ', $config['fields']);
                    $placeholders = implode(', ', array_fill(0, count($values), '?'));
                    $this->q('INSERT INTO ' . $config['table'] . " ({$columns}) VALUES ({$placeholders})", array_values($values));
                    $recordId = (int) $this->db->lastInsertId();
                    $action = 'création';
                }
                $this->audit($type === 'customers' ? 'membres_ecole' : $config['table'], $recordId, $action);
            });
            $this->go('/' . $type, 'Fiche enregistrée.');
        }, '/' . $type, $initial);
    }

    // Suppression avec confirmation
    public function directoryState(string $type, int $id): void
    {
        $config = $this->directoryConfig($type);
        $this->csrf();
        try {
            $this->tx(function () use ($config, $type, $id): void {
                $row = $this->find($config['table'], $id);
                if (!$row['supprime_le']) {
                    if ($type === 'customers') {
                        $linked = $this->one('SELECT id FROM objets_trouves WHERE declare_par_id = ? AND supprime_le IS NULL UNION SELECT id FROM reclamations WHERE reclamant_id = ? AND supprime_le IS NULL LIMIT 1', [$id, $id]);
                        $this->requireValue(!$row['utilisateur_id'] && !$linked, 'Ce membre est lié à un compte, un objet ou une réclamation.');
                    } else {
                        $column = $type === 'categories' ? 'categorie_id' : 'lieu_id';
                        $linked = $this->one("SELECT id FROM objets_trouves WHERE {$column} = ? AND supprime_le IS NULL", [$id]);
                        $this->requireValue(!$linked, 'Des objets actifs utilisent cette fiche.');
                    }
                    $this->q('UPDATE ' . $config['table'] . ' SET supprime_le = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
                    $action = 'suppression';
                } else {
                    $this->q('UPDATE ' . $config['table'] . ' SET supprime_le = NULL WHERE id = ?', [$id]);
                    $action = 'restauration';
                }
                $this->audit($config['table'], $id, $action);
            });
            $this->go('/' . $type, 'État modifié.');
        } catch (DomainException $exception) {
            $this->go('/' . $type . '/' . $id, $exception->getMessage());
        }
    }

    public function profile(): void
    {
        $this->guard();
        $member = $this->find('membres_ecole', (int) ($this->u['member_id'] ?? 0));
        $initial = ['first_name' => $member['prenom'], 'last_name' => $member['nom'], 'email' => $this->u['email']];
        $fields = [$this->field('first_name', 'Prénom'), $this->field('last_name', 'Nom'), $this->field('email', 'Courriel', 'email'), $this->field('current', 'Mot de passe actuel', 'password'), $this->field('password', 'Nouveau mot de passe (facultatif)', 'password')];
        $this->form('Mon profil', $fields, function (): void {
            $password = $_POST['password'] ?? '';
            $current = $_POST['current'] ?? '';
            $this->requireValue(is_string($current) && password_verify($current, $this->u['password_hash']), 'Mot de passe actuel incorrect.');
            $this->requireValue($this->val('first_name') !== '' && $this->val('last_name') !== '' && filter_var($this->val('email'), FILTER_VALIDATE_EMAIL) && is_string($password) && ($password === '' || strlen($password) >= 10), 'Vérifiez les champs.');
            $this->tx(function () use ($password): void {
                $this->q('UPDATE membres_ecole SET prenom = ?, nom = ? WHERE id = ?', [$this->val('first_name'), $this->val('last_name'), $this->u['member_id']]);
                $hash = $password === '' ? $this->u['password_hash'] : password_hash($password, PASSWORD_DEFAULT);
                $this->q('UPDATE utilisateurs SET courriel = ?, mot_de_passe_hash = ? WHERE id = ?', [$this->val('email'), $hash, $this->u['id']]);
                $this->audit('utilisateurs', (int) $this->u['id'], 'profil');
            });
            $this->go('/profile', 'Profil mis à jour.');
        }, '/dashboard', $initial);
    }

    public function accounts(): void
    {
        $this->guard('admin');
        $rows = $this->all("SELECT u.id, u.courriel AS email,
            CASE u.role WHEN 'administrateur' THEN 'admin' WHEN 'gestionnaire' THEN 'manager' ELSE 'user' END AS role,
            u.actif AS active, m.prenom AS first_name, m.nom AS last_name
            FROM utilisateurs u LEFT JOIN membres_ecole m ON m.utilisateur_id = u.id ORDER BY u.id");
        $this->view('Comptes', 'accounts', compact('rows'));
    }

    public function accountAction(int $id): void
    {
        $this->guard('admin');
        $this->csrf();
        $roles = ['user' => 'utilisateur', 'manager' => 'gestionnaire', 'admin' => 'administrateur'];
        $role = $this->val('role');
        $active = $this->val('active');
        if ($id === (int) $this->u['id'] || !isset($roles[$role]) || !in_array($active, ['0', '1'], true)) {
            $this->go('/accounts', 'Modification interdite.');
        }
        $this->tx(function () use ($id, $roles, $role, $active): void {
            $this->q('UPDATE utilisateurs SET role = ?, actif = ? WHERE id = ?', [$roles[$role], (int) $active, $id]);
            $this->audit('utilisateurs', $id, 'rôle/état');
        });
        $this->go('/accounts', 'Compte modifié.');
    }

    public function settings(): void
    {
        $this->guard('admin');
        $settings = array_column($this->all('SELECT cle, valeur FROM parametres'), 'valeur', 'cle');
        $initial = ['school_name' => $settings['nom_ecole'] ?? '', 'instructions' => $settings['instructions'] ?? ''];
        $fields = [$this->field('school_name', 'Établissement'), $this->field('instructions', 'Consignes', 'textarea')];
        $this->form('Paramètres', $fields, function (): void {
            foreach (['school_name' => 'nom_ecole', 'instructions' => 'instructions'] as $input => $key) {
                $value = $this->val($input);
                $this->requireValue($value !== '', 'Tous les champs sont obligatoires.');
                $this->q('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON CONFLICT(cle) DO UPDATE SET valeur = excluded.valeur', [$key, $value]);
            }
            $this->audit('parametres', 0, 'modification');
            $this->go('/settings', 'Paramètres enregistrés.');
        }, '/dashboard', $initial);
    }

    public function history(): void
    {
        $this->guard('manager');
        $sql = "SELECT j.id, j.entite AS entity, j.entite_id AS entity_id, j.action, j.cree_le AS created_at, COALESCE(u.courriel, '—') AS actor FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id ORDER BY j.id DESC";
        $this->listing('Journal des actions', $sql, [], ['entity' => 'Entité', 'entity_id' => 'Identifiant', 'action' => 'Action', 'actor' => 'Compte', 'created_at' => 'Date'], '/history');
    }
}
