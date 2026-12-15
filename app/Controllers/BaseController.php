<?php
namespace App\Controllers;

use DomainException;
use PDO;

abstract class BaseController
{
    protected ?array $u;

    protected const ORDER_STATUSES = [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];

    protected const PURCHASE_STATUSES = [
        'draft' => 'Brouillon',
        'ordered' => 'Commandée',
        'received' => 'Reçue',
        'cancelled' => 'Annulée',
    ];

    public function __construct(protected PDO $db)
    {
        $this->u = $this->one(
            "SELECT u.id, u.courriel AS email, u.mot_de_passe_hash AS password_hash,
                    CASE u.role_utilisateur WHEN 'administrateur' THEN 'admin'
                                            WHEN 'gestionnaire' THEN 'manager' ELSE 'user' END AS role,
                    c.id AS client_id, c.prenom AS first_name, c.nom AS last_name
             FROM utilisateurs u
             LEFT JOIN clients c ON c.utilisateur_id = u.id AND c.deleted_at IS NULL
             WHERE u.id = ? AND u.actif = 1",
            [$_SESSION['uid'] ?? 0]
        );
    }

    protected function q(string $sql, array $args = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    protected function all(string $sql, array $args = []): array
    {
        return $this->q($sql, $args)->fetchAll();
    }

    protected function one(string $sql, array $args = []): ?array
    {
        return $this->q($sql, $args)->fetch() ?: null;
    }

    protected function post(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function val(string $key, string $default = ''): string
    {
        return trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
    }

    protected function get(string $key, string $default = ''): string
    {
        return trim(is_string($_GET[$key] ?? null) ? $_GET[$key] : $default);
    }

    protected function staff(): bool
    {
        return in_array($this->u['role'] ?? '', ['manager', 'admin'], true);
    }

    protected function guard(string $role = 'user'): void
    {
        if (!$this->u) {
            $this->go('/login');
        }
        if (($role === 'manager' && !$this->staff()) || ($role === 'admin' && $this->u['role'] !== 'admin')) {
            $this->error(403, 'Accès refusé.');
            exit;
        }
    }

    protected function own(array $row, string $ownerKey = 'client_id'): void
    {
        if (!$this->staff() && (int) $row[$ownerKey] !== (int) ($this->u['client_id'] ?? 0)) {
            $this->error(403, 'Accès refusé.');
            exit;
        }
    }

    protected function find(string $table, int $id): array
    {
        $allowed = ['utilisateurs', 'clients', 'categories', 'produits', 'commandes', 'lignes_commande', 'fournisseurs', 'achats', 'lignes_achat'];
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

    protected function go(string $url, ?string $message = null): never
    {
        if ($message !== null) {
            $_SESSION['flash'] = $message;
        }
        header('Location: ' . $url, true, 303);
        exit;
    }

    protected function csrf(): void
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

    protected function audit(string $entity, int $id, string $action): void
    {
        $this->q(
            'INSERT INTO journal_actions (utilisateur_id, entite, entite_id, action_faite) VALUES (?, ?, ?, ?)',
            [$this->u['id'] ?? null, $entity, $id, $action]
        );
    }

    protected function tx(callable $callback): void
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

    protected function requireValue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new DomainException($message);
        }
    }

    protected function view(string $title, string $kind, array $viewData = []): void
    {
        $u = $this->u;
        $staff = $this->staff();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $csrf = $_SESSION['csrf'];
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        extract($viewData, EXTR_SKIP);
        require __DIR__ . '/../Views/layouts/main.php';
    }

    public function error(int $code, string $message): void
    {
        \Flight::response()->status($code);
        $this->view((string) $code, 'error', compact('message'));
    }

    protected function form(string $title, array $fields, callable $handler, string $back, array $initial = []): void
    {
        $error = null;
        $values = $initial;
        if ($this->post()) {
            $this->csrf();
            $values = $_POST;
            if (isset($_POST['product_ids'], $_POST['quantities']) && is_array($_POST['product_ids']) && is_array($_POST['quantities'])) {
                $costs = is_array($_POST['unit_costs'] ?? null) ? $_POST['unit_costs'] : [];
                $values['items'] = [];
                foreach ($_POST['product_ids'] as $index => $productId) {
                    $values['items'][] = [
                        'product_id' => $productId,
                        'quantity' => $_POST['quantities'][$index] ?? '',
                        'unit_cost' => $costs[$index] ?? '',
                    ];
                }
            }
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

    protected function field(string $name, string $label, string $type = 'text', array $options = []): array
    {
        return compact('name', 'label', 'type', 'options');
    }

    protected function options(string $table): array
    {
        $allowed = ['categories' => ['categories', 'nom']];
        if (!isset($allowed[$table])) {
            return [];
        }
        [$source, $column] = $allowed[$table];
        return array_column($this->all("SELECT id, {$column} FROM {$source} WHERE deleted_at IS NULL ORDER BY {$column}"), $column, 'id');
    }

    protected function listing(string $title, string $sql, array $args, array $columns, string $base, ?string $new = null, array $filters = []): void
    {
        $page = max(1, min(100000, (int) $this->get('page', '1')));
        $total = (int) $this->q("SELECT COUNT(*) FROM ({$sql})", $args)->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($page, $pages);
        $rows = $this->all($sql . ' LIMIT 10 OFFSET ' . (($page - 1) * 10), $args);
        $this->view($title, 'list', compact('rows', 'columns', 'base', 'new', 'filters', 'page', 'pages', 'total'));
    }

}
