<?php
namespace App\Controllers;

use DomainException;

final class DirectoryController extends BaseController
{
    private const DIRECTORIES = [
        'membres_ecole' => ['table' => 'membres_ecole', 'label' => 'Membres', 'fields' => ['prenom', 'nom', 'type_membre']],
        'categories' => ['table' => 'categories', 'label' => 'Catégories', 'fields' => ['nom']],
        'lieux' => ['table' => 'lieux', 'label' => 'Lieux', 'fields' => ['nom']],
    ];

    private function directoryConfig(string $type): array
    {
        $this->guard('manager');
        if (!isset(self::DIRECTORIES[$type])) {
            $this->error(404, 'Page introuvable.');
            exit;
        }
        return self::DIRECTORIES[$type];
    }

    public function directory(string $type): void
    {
        $config = $this->directoryConfig($type);
        $trash = $this->get('trash') === '1';
        $where = $trash ? 'supprime_le IS NOT NULL' : 'supprime_le IS NULL';
        $args = [];
        if ($this->get('q') !== '') {
            $column = $type === 'membres_ecole' ? "(prenom || ' ' || nom || ' ' || type_membre)" : 'nom';
            $where .= " AND {$column} LIKE ?";
            $args[] = '%' . $this->get('q') . '%';
        }
        $columns = $type === 'membres_ecole' ? ['prenom' => 'Prénom', 'nom' => 'Nom', 'type_membre' => 'Type'] : ['nom' => 'Nom'];
        $sql = 'SELECT id, ' . implode(', ', array_keys($columns)) . ' FROM ' . $config['table'] . " WHERE {$where} ORDER BY id DESC";
        $this->listing($config['label'], $sql, $args, $columns, '/' . $type, '/' . $type . '/new', [$this->field('q', 'Recherche'), $this->field('trash', 'Corbeille', 'select', ['1' => 'Fiches supprimées'])]);
    }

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

    public function directoryForm(string $type, ?int $id = null): void
    {
        $config = $this->directoryConfig($type);
        $row = $id ? $this->find($config['table'], $id) : [];
        if ($id && $row['supprime_le']) {
            $this->error(409, 'Fiche supprimée.');
            return;
        }
        $fields = [];
        if ($type === 'membres_ecole') {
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
            if ($type === 'membres_ecole') {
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
                $this->audit($type === 'membres_ecole' ? 'membres_ecole' : $config['table'], $recordId, $action);
            });
            $this->go('/' . $type, 'Fiche enregistrée.');
        }, '/' . $type, $initial);
    }

    public function directoryState(string $type, int $id): void
    {
        $config = $this->directoryConfig($type);
        $this->csrf();
        try {
            $this->tx(function () use ($config, $type, $id): void {
                $row = $this->find($config['table'], $id);
                if (!$row['supprime_le']) {
                    if ($type === 'membres_ecole') {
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

}
