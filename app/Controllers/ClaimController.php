<?php
namespace App\Controllers;

use DomainException;

final class ClaimController extends BaseController
{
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

}
