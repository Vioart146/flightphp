<?php
namespace App\Controllers;

use DomainException;

final class DirectoryController extends BaseController
{
    private const DIRECTORIES = [
        'categories' => ['table' => 'categories', 'label' => 'Catégories'],
        'products' => ['table' => 'produits', 'label' => 'Produits'],
        'clients' => ['table' => 'clients', 'label' => 'Clients'],
        'suppliers' => ['table' => 'fournisseurs', 'label' => 'Fournisseurs'],
    ];

    private function config(string $type, bool $write = false): array
    {
        if (!isset(self::DIRECTORIES[$type])) {
            $this->error(404, 'Page introuvable.');
            exit;
        }
        if ($write || $type !== 'products') {
            $this->guard('manager');
        }
        return self::DIRECTORIES[$type];
    }

    public function directory(string $type): void
    {
        $config = $this->config($type);
        $trash = $this->staff() && $this->get('trash') === '1';
        $where = $trash ? 'x.deleted_at IS NOT NULL' : 'x.deleted_at IS NULL';
        $args = [];
        if ($this->get('q') !== '') {
            $columns = match ($type) {
                'clients' => "x.prenom || ' ' || x.nom || ' ' || x.courriel",
                'suppliers' => 'x.nom || x.coordonnees',
                default => 'x.nom',
            };
            $where .= " AND ({$columns}) LIKE ?";
            $args[] = '%' . $this->get('q') . '%';
        }
        [$select, $columns] = match ($type) {
            'categories' => ['SELECT x.id, x.nom, x.description_categorie AS description FROM categories x', ['nom' => 'Nom', 'description' => 'Description']],
            'products' => ['SELECT x.id, x.nom, c.nom AS category, x.prix, x.stock FROM produits x JOIN categories c ON c.id = x.categorie_id AND c.deleted_at IS NULL', ['nom' => 'Produit', 'category' => 'Catégorie', 'prix' => 'Prix (MGA)', 'stock' => 'Stock']],
            'clients' => ['SELECT x.id, x.prenom, x.nom, x.courriel AS email, x.telephone FROM clients x', ['prenom' => 'Prénom', 'nom' => 'Nom', 'email' => 'Courriel', 'telephone' => 'Téléphone']],
            default => ['SELECT x.id, x.nom, x.coordonnees FROM fournisseurs x', ['nom' => 'Fournisseur', 'coordonnees' => 'Coordonnées']],
        };
        $sql = $select . " WHERE {$where} ORDER BY x.id DESC";
        $this->listing($config['label'], $sql, $args, $columns, '/' . $type, $this->staff() ? '/' . $type . '/new' : null, [$this->field('q', 'Recherche')]);
    }

    public function directoryDetail(string $type, int $id): void
    {
        $config = $this->config($type);
        $row = $this->find($config['table'], $id);
        if ($type === 'products' && $row['deleted_at'] !== null && !$this->staff()) {
            $this->error(404, 'Produit introuvable.');
            return;
        }
        $labels = match ($type) {
            'categories' => ['nom' => 'Nom', 'description_categorie' => 'Description'],
            'products' => ['nom' => 'Produit', 'categorie_id' => 'Catégorie', 'description_produit' => 'Description', 'prix' => 'Prix (MGA)', 'stock' => 'Stock'],
            'clients' => ['prenom' => 'Prénom', 'nom' => 'Nom', 'courriel' => 'Courriel', 'telephone' => 'Téléphone', 'adresse' => 'Adresse'],
            default => ['nom' => 'Fournisseur', 'coordonnees' => 'Coordonnées'],
        };
        if ($type === 'products') {
            $category = $this->one('SELECT nom FROM categories WHERE id = ?', [$row['categorie_id']]);
            $row['categorie_id'] = $category['nom'] ?? '—';
        }
        $data = [];
        foreach ($labels as $key => $label) {
            $data[$label] = $row[$key] ?? '—';
        }
        $links = $row['deleted_at'] || !$this->staff() ? [] : ['Modifier' => "/{$type}/{$id}/edit"];
        $this->view($config['label'], 'detail', compact('data', 'links') + [
            'buttons' => $this->staff() ? [['url' => "/{$type}/{$id}/state", 'label' => $row['deleted_at'] ? 'Restaurer' : 'Supprimer']] : [],
            'back' => '/' . $type,
        ]);
    }

    public function directoryForm(string $type, ?int $id = null): void
    {
        $config = $this->config($type, true);
        $row = $id ? $this->find($config['table'], $id) : [];
        if ($id && $row['deleted_at']) {
            $this->error(409, 'Fiche supprimée.');
            return;
        }
        $fields = match ($type) {
            'categories' => [
                $this->field('nom', 'Nom'),
                $this->field('description_categorie', 'Description', 'textarea'),
            ],
            'products' => [
                $this->field('categorie_id', 'Catégorie', 'select', $this->activeOptions('categories', 'nom')),
                $this->field('nom', 'Nom'),
                $this->field('description_produit', 'Description', 'textarea'),
                $this->field('prix', 'Prix (MGA)', 'number'),
                $this->field('stock', 'Stock', 'number'),
            ],
            'clients' => [
                $this->field('prenom', 'Prénom'),
                $this->field('nom', 'Nom'),
                $this->field('courriel', 'Courriel', 'email'),
                $this->field('telephone', 'Téléphone'),
                $this->field('adresse', 'Adresse', 'textarea'),
            ],
            default => [
                $this->field('nom', 'Nom'),
                $this->field('coordonnees', 'Coordonnées', 'textarea'),
            ],
        };
        $initial = [];
        foreach ($fields as $field) {
            $key = $field['name'];
            $initial[$key] = $row[$key] ?? '';
        }
        $this->form(($id ? 'Modifier — ' : 'Créer — ') . $config['label'], $fields, function () use ($type, $config, $id): void {
            $values = [];
            $names = match ($type) {
                'categories' => ['nom', 'description_categorie'],
                'products' => ['categorie_id', 'nom', 'description_produit', 'prix', 'stock'],
                'clients' => ['prenom', 'nom', 'courriel', 'telephone', 'adresse'],
                default => ['nom', 'coordonnees'],
            };
            foreach ($names as $name) {
                $values[$name] = $this->val($name);
            }
            if ($type === 'categories') {
                $this->requireValue($values['nom'] !== '', 'Le nom de la catégorie est obligatoire.');
            } elseif ($type === 'products') {
                $category = (int) $values['categorie_id'];
                $price = filter_var($values['prix'], FILTER_VALIDATE_FLOAT);
                $stock = filter_var($values['stock'], FILTER_VALIDATE_INT);
                $this->requireValue($category > 0 && $this->one('SELECT id FROM categories WHERE id = ? AND deleted_at IS NULL', [$category]) !== null, 'Choisissez une catégorie active.');
                $this->requireValue($values['nom'] !== '' && $price !== false && $price >= 0 && $stock !== false && $stock >= 0, 'Vérifiez le nom, le prix et le stock.');
                $values['categorie_id'] = $category;
                $values['prix'] = $price;
                $values['stock'] = $stock;
            } elseif ($type === 'clients') {
                $this->requireValue($values['prenom'] !== '' && $values['nom'] !== '' && filter_var($values['courriel'], FILTER_VALIDATE_EMAIL), 'Vérifiez les coordonnées du client.');
            } else {
                $this->requireValue($values['nom'] !== '' && $values['coordonnees'] !== '', 'Le nom et les coordonnées sont obligatoires.');
            }
            $this->tx(function () use ($config, $id, $values, $type): void {
                if ($id) {
                    $assignments = implode(' = ?, ', array_keys($values)) . ' = ?';
                    $this->q('UPDATE ' . $config['table'] . " SET {$assignments} WHERE id = ? AND deleted_at IS NULL", [...array_values($values), $id]);
                    $recordId = $id;
                    $action = 'modification';
                    if ($type === 'clients') {
                        $client = $this->find('clients', $id);
                        if ($client['utilisateur_id'] !== null) {
                            $this->q('UPDATE utilisateurs SET courriel = ? WHERE id = ?', [$values['courriel'], $client['utilisateur_id']]);
                        }
                    }
                } else {
                    $columns = implode(', ', array_keys($values));
                    $placeholders = implode(', ', array_fill(0, count($values), '?'));
                    $this->q('INSERT INTO ' . $config['table'] . " ({$columns}) VALUES ({$placeholders})", array_values($values));
                    $recordId = (int) $this->db->lastInsertId();
                    $action = 'création';
                }
                $this->audit($config['table'], $recordId, $action);
            });
            $this->go('/' . $type, 'Fiche enregistrée.');
        }, '/' . $type, $initial);
    }

    public function directoryState(string $type, int $id): void
    {
        $config = $this->config($type, true);
        $this->csrf();
        try {
            $this->tx(function () use ($config, $type, $id): void {
                $row = $this->find($config['table'], $id);
                if (!$row['deleted_at']) {
                    $linked = match ($type) {
                        'categories' => $this->one('SELECT id FROM produits WHERE categorie_id = ? AND deleted_at IS NULL LIMIT 1', [$id]),
                        'products' => $this->one('SELECT id FROM lignes_commande WHERE produit_id = ? AND deleted_at IS NULL UNION SELECT id FROM lignes_achat WHERE produit_id = ? AND deleted_at IS NULL LIMIT 1', [$id, $id]),
                        'clients' => $this->one('SELECT id FROM commandes WHERE client_id = ? AND deleted_at IS NULL LIMIT 1', [$id]),
                        default => $this->one('SELECT id FROM achats WHERE fournisseur_id = ? AND deleted_at IS NULL LIMIT 1', [$id]),
                    };
                    $this->requireValue(!$linked, 'Cette fiche est utilisée par une commande ou un approvisionnement.');
                    $this->q('UPDATE ' . $config['table'] . ' SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
                    $action = 'suppression logique';
                } else {
                    $this->q('UPDATE ' . $config['table'] . ' SET deleted_at = NULL WHERE id = ?', [$id]);
                    $action = 'restauration';
                }
                $this->audit($config['table'], $id, $action);
            });
            $this->go('/' . $type, 'État modifié.');
        } catch (DomainException $exception) {
            $this->go('/' . $type . '/' . $id, $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());
            $this->go('/' . $type . '/' . $id, 'Suppression impossible : vérifiez les données liées.');
        }
    }

    private function activeOptions(string $table, string $column): array
    {
        return array_column($this->all("SELECT id, {$column} FROM {$table} WHERE deleted_at IS NULL ORDER BY {$column}"), $column, 'id');
    }
}
