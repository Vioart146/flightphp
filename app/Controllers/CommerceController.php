<?php
namespace App\Controllers;

use DomainException;

final class CommerceController extends BaseController
{
    public function orders(): void
    {
        $this->guard();
        $sql = "SELECT o.id, c.prenom || ' ' || c.nom AS client, o.statut AS status,
                       o.total, o.cree_le AS created_at
                FROM commandes o JOIN clients c ON c.id = o.client_id
                WHERE o.deleted_at IS NULL";
        $args = [];
        if (!$this->staff()) {
            $sql .= ' AND o.client_id = ?';
            $args[] = (int) ($this->u['client_id'] ?? 0);
        }
        $this->listing('Commandes', $sql . ' ORDER BY o.id DESC', $args, [
            'id' => 'N°', 'client' => 'Client', 'status' => 'Statut', 'total' => 'Total (MGA)', 'created_at' => 'Date',
        ], '/orders', '/orders/new');
    }

    public function orderForm(): void
    {
        $this->guard();
        if (!$this->staff() && (int) ($this->u['client_id'] ?? 0) < 1) {
            $this->error(403, 'Un profil client est nécessaire pour commander.');
            return;
        }
        $clientOptions = $this->optionsFor('clients', "prenom || ' ' || nom || ' — ' || courriel");
        $productOptions = $this->optionsFor('produits', "nom || ' — ' || printf('%g MGA · stock %d', prix, stock)", 'stock > 0');
        $fields = [];
        if ($this->staff()) {
            $fields[] = $this->field('client_id', 'Client', 'select', $clientOptions);
        }
        $fields[] = $this->field('items', 'Articles commandés', 'line_items', ['products' => $productOptions]);
        $this->form('Nouvelle commande', $fields, function () use ($clientOptions): void {
            $clientId = $this->staff() ? (int) $this->val('client_id') : (int) ($this->u['client_id'] ?? 0);
            $this->requireValue($clientId > 0 && isset($clientOptions[$clientId]), 'Choisissez un client actif.');
            $items = $this->readItems(false);
            $this->tx(function () use ($clientId, $items): void {
                $this->q("INSERT INTO commandes (client_id, statut) VALUES (?, 'draft')", [$clientId]);
                $orderId = (int) $this->db->lastInsertId();
                foreach ($items as $item) {
                    $product = $this->one('SELECT id, prix, stock FROM produits WHERE id = ? AND deleted_at IS NULL', [$item['product_id']]);
                    $this->requireValue($product !== null && $product['stock'] >= $item['quantity'], 'Un produit est indisponible ou son stock est insuffisant.');
                    $this->q('INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)', [$orderId, $product['id'], $item['quantity'], $product['prix']]);
                }
                $this->audit('commandes', $orderId, 'création brouillon');
            });
            $this->go('/orders', 'Commande créée en brouillon.');
        }, '/orders');
    }

    public function orderDetail(int $id): void
    {
        $this->guard();
        $order = $this->find('commandes', $id);
        if ($order['deleted_at'] !== null) {
            $this->error(404, 'Commande supprimée.');
            return;
        }
        $this->own($order);
        $client = $this->one('SELECT prenom, nom, courriel FROM clients WHERE id = ?', [$order['client_id']]);
        $lines = $this->all("SELECT p.nom AS product, l.quantite AS quantity, l.prix_unitaire AS price,
                                    l.quantite * l.prix_unitaire AS subtotal
                             FROM lignes_commande l JOIN produits p ON p.id = l.produit_id
                             WHERE l.commande_id = ? AND l.deleted_at IS NULL", [$id]);
        $data = ['Client' => trim(($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? '')), 'Courriel' => $client['courriel'] ?? '—', 'Statut' => $order['statut'], 'Total (MGA)' => number_format((float) $order['total'], 2, ',', ' '), 'Créée le' => $order['cree_le']];
        $buttons = [];
        if ($order['statut'] === 'draft') {
            $buttons[] = $this->statusButton('/orders/' . $id . '/status', 'Annuler', 'cancelled');
            if ($this->staff()) {
                $buttons[] = $this->statusButton('/orders/' . $id . '/status', 'Valider', 'validated');
            }
        } elseif ($this->staff() && $order['statut'] === 'validated') {
            $buttons[] = $this->statusButton('/orders/' . $id . '/status', 'Marquer livrée', 'delivered');
            $buttons[] = $this->statusButton('/orders/' . $id . '/status', 'Annuler et restituer le stock', 'cancelled');
        }
        $this->view('Commande n°' . $id, 'commerce_detail', compact('data', 'lines', 'buttons') + ['back' => '/orders']);
    }

    public function orderStatus(int $id): void
    {
        $this->guard();
        $this->csrf();
        try {
            $this->tx(function () use ($id): void {
            $order = $this->find('commandes', $id);
            $this->requireValue($order['deleted_at'] === null, 'Commande supprimée.');
            $this->own($order);
            $next = $this->val('status');
            $current = $order['statut'];
            $allowed = $current === 'draft'
                ? ($this->staff() ? ['validated', 'cancelled'] : ['cancelled'])
                : ($this->staff() && $current === 'validated' ? ['delivered', 'cancelled'] : []);
            $this->requireValue(in_array($next, $allowed, true), 'Transition de statut non autorisée.');
            $lines = $this->all('SELECT produit_id, quantite FROM lignes_commande WHERE commande_id = ? AND deleted_at IS NULL', [$id]);
            if ($next === 'validated') {
                foreach ($lines as $line) {
                    $changed = $this->q('UPDATE produits SET stock = stock - ? WHERE id = ? AND deleted_at IS NULL AND stock >= ?', [$line['quantite'], $line['produit_id'], $line['quantite']])->rowCount();
                    $this->requireValue($changed === 1, 'Stock insuffisant : commande non validée.');
                }
            } elseif ($next === 'cancelled' && $current === 'validated') {
                foreach ($lines as $line) {
                    $this->q('UPDATE produits SET stock = stock + ? WHERE id = ?', [$line['quantite'], $line['produit_id']]);
                }
            }
            $this->q('UPDATE commandes SET statut = ?, modifie_le = CURRENT_TIMESTAMP WHERE id = ?', [$next, $id]);
            $this->audit('commandes', $id, 'statut ' . $current . ' → ' . $next);
            });
        } catch (DomainException $exception) {
            $this->go('/orders/' . $id, $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());
            $this->go('/orders/' . $id, 'Mise à jour impossible : vérifiez le stock et le statut.');
        }
        $this->go('/orders/' . $id, 'Statut de la commande mis à jour.');
    }

    public function purchases(): void
    {
        $this->guard('manager');
        $sql = "SELECT a.id, f.nom AS supplier, a.statut AS status, a.total, a.cree_le AS created_at
                FROM achats a JOIN fournisseurs f ON f.id = a.fournisseur_id
                WHERE a.deleted_at IS NULL ORDER BY a.id DESC";
        $this->listing('Approvisionnements', $sql, [], [
            'id' => 'N°', 'supplier' => 'Fournisseur', 'status' => 'Statut', 'total' => 'Total (MGA)', 'created_at' => 'Date',
        ], '/purchases', '/purchases/new');
    }

    public function purchaseForm(): void
    {
        $this->guard('manager');
        $suppliers = $this->optionsFor('fournisseurs', 'nom');
        $products = $this->optionsFor('produits', 'nom');
        $fields = [
            $this->field('supplier_id', 'Fournisseur', 'select', $suppliers),
            $this->field('items', 'Articles reçus', 'line_items', ['products' => $products, 'cost' => true]),
        ];
        $this->form('Nouvel approvisionnement', $fields, function () use ($suppliers): void {
            $supplierId = (int) $this->val('supplier_id');
            $this->requireValue($supplierId > 0 && isset($suppliers[$supplierId]), 'Choisissez un fournisseur actif.');
            $items = $this->readItems(true);
            $this->tx(function () use ($supplierId, $items): void {
                $this->q("INSERT INTO achats (fournisseur_id, statut) VALUES (?, 'draft')", [$supplierId]);
                $purchaseId = (int) $this->db->lastInsertId();
                foreach ($items as $item) {
                    $active = $this->one('SELECT id FROM produits WHERE id = ? AND deleted_at IS NULL', [$item['product_id']]);
                    $this->requireValue($active !== null, 'Un produit choisi n’est plus actif.');
                    $this->q('INSERT INTO lignes_achat (achat_id, produit_id, quantite, cout_unitaire) VALUES (?, ?, ?, ?)', [$purchaseId, $item['product_id'], $item['quantity'], $item['unit_cost']]);
                }
                $this->audit('achats', $purchaseId, 'création brouillon');
            });
            $this->go('/purchases', 'Approvisionnement créé en brouillon.');
        }, '/purchases');
    }

    public function purchaseDetail(int $id): void
    {
        $this->guard('manager');
        $purchase = $this->find('achats', $id);
        if ($purchase['deleted_at'] !== null) {
            $this->error(404, 'Approvisionnement supprimé.');
            return;
        }
        $supplier = $this->one('SELECT nom FROM fournisseurs WHERE id = ?', [$purchase['fournisseur_id']]);
        $lines = $this->all("SELECT p.nom AS product, l.quantite AS quantity, l.cout_unitaire AS price,
                                    l.quantite * l.cout_unitaire AS subtotal
                             FROM lignes_achat l JOIN produits p ON p.id = l.produit_id
                             WHERE l.achat_id = ? AND l.deleted_at IS NULL", [$id]);
        $data = ['Fournisseur' => $supplier['nom'] ?? '—', 'Statut' => $purchase['statut'], 'Total (MGA)' => number_format((float) $purchase['total'], 2, ',', ' '), 'Créé le' => $purchase['cree_le']];
        $buttons = [];
        if ($purchase['statut'] === 'draft') {
            $buttons[] = $this->statusButton('/purchases/' . $id . '/status', 'Annuler', 'cancelled');
            $buttons[] = $this->statusButton('/purchases/' . $id . '/status', 'Commander', 'ordered');
        } elseif ($purchase['statut'] === 'ordered') {
            $buttons[] = $this->statusButton('/purchases/' . $id . '/status', 'Réceptionner et ajouter au stock', 'received');
            $buttons[] = $this->statusButton('/purchases/' . $id . '/status', 'Annuler', 'cancelled');
        }
        $this->view('Approvisionnement n°' . $id, 'commerce_detail', compact('data', 'lines', 'buttons') + ['back' => '/purchases']);
    }

    public function purchaseStatus(int $id): void
    {
        $this->guard('manager');
        $this->csrf();
        try {
            $this->tx(function () use ($id): void {
            $purchase = $this->find('achats', $id);
            $this->requireValue($purchase['deleted_at'] === null, 'Approvisionnement supprimé.');
            $current = $purchase['statut'];
            $next = $this->val('status');
            $allowed = $current === 'draft' ? ['ordered', 'cancelled'] : ($current === 'ordered' ? ['received', 'cancelled'] : []);
            $this->requireValue(in_array($next, $allowed, true), 'Transition de statut non autorisée.');
            if ($next === 'received') {
                $lines = $this->all('SELECT produit_id, quantite FROM lignes_achat WHERE achat_id = ? AND deleted_at IS NULL', [$id]);
                foreach ($lines as $line) {
                    $this->q('UPDATE produits SET stock = stock + ? WHERE id = ?', [$line['quantite'], $line['produit_id']]);
                }
            }
            $this->q('UPDATE achats SET statut = ?, modifie_le = CURRENT_TIMESTAMP WHERE id = ?', [$next, $id]);
            $this->audit('achats', $id, 'statut ' . $current . ' → ' . $next);
            });
        } catch (DomainException $exception) {
            $this->go('/purchases/' . $id, $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());
            $this->go('/purchases/' . $id, 'Mise à jour de l’approvisionnement impossible.');
        }
        $this->go('/purchases/' . $id, 'Statut de l’approvisionnement mis à jour.');
    }

    private function optionsFor(string $table, string $labelSql, string $condition = '1 = 1'): array
    {
        return array_column($this->all("SELECT id, {$labelSql} AS label FROM {$table} WHERE deleted_at IS NULL AND {$condition} ORDER BY id"), 'label', 'id');
    }

    private function readItems(bool $withCosts): array
    {
        $products = $_POST['product_ids'] ?? [];
        $quantities = $_POST['quantities'] ?? [];
        $costs = $_POST['unit_costs'] ?? [];
        $this->requireValue(is_array($products) && is_array($quantities) && (!$withCosts || is_array($costs)), 'Liste d’articles invalide.');
        $items = [];
        foreach ($products as $index => $productValue) {
            if (!is_string($productValue) || $productValue === '') {
                continue;
            }
            $productId = filter_var($productValue, FILTER_VALIDATE_INT);
            $quantityValue = $quantities[$index] ?? null;
            $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
            $this->requireValue($productId !== false && $productId > 0 && $quantity !== false && $quantity > 0, 'Chaque article doit avoir un produit et une quantité entière positive.');
            $item = ['product_id' => $productId, 'quantity' => $quantity];
            if ($withCosts) {
                $cost = filter_var($costs[$index] ?? null, FILTER_VALIDATE_FLOAT);
                $this->requireValue($cost !== false && $cost >= 0, 'Le coût unitaire doit être positif ou nul.');
                $item['unit_cost'] = $cost;
            }
            $items[] = $item;
        }
        $this->requireValue($items !== [], 'Ajoutez au moins un article.');
        if (!$withCosts) {
            $grouped = [];
            foreach ($items as $item) {
                $productId = $item['product_id'];
                $grouped[$productId] = ($grouped[$productId] ?? 0) + $item['quantity'];
            }
            $items = [];
            foreach ($grouped as $productId => $quantity) {
                $items[] = ['product_id' => $productId, 'quantity' => $quantity];
            }
        }
        return $items;
    }

    private function statusButton(string $url, string $label, string $status): array
    {
        return ['url' => $url, 'label' => $label, 'status' => $status];
    }
}
