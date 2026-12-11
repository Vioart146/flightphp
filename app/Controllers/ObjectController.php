<?php
namespace App\Controllers;

use DomainException;

final class ObjectController extends BaseController
{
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

}
