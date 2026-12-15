<?php
namespace App\Controllers;

final class HomeController extends BaseController
{
    public function home(): void
    {
        $products = $this->all("SELECT p.nom, p.description_produit, p.prix, c.nom AS category
            FROM produits p JOIN categories c ON c.id = p.categorie_id
            WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
            ORDER BY p.id DESC LIMIT 8");
        $settings = array_column($this->all('SELECT cle, valeur FROM parametres'), 'valeur', 'cle');
        $shop = $settings['nom_magasin'] ?? 'Paperstore';
        $instructions = $settings['instructions'] ?? 'Découvrez notre catalogue de fournitures de papeterie.';
        $this->view('Accueil', 'home', compact('products', 'instructions', 'shop'));
    }

    public function dashboard(): void
    {
        $this->guard();
        $orderFilter = $this->staff() ? '' : ' AND client_id = ' . (int) ($this->u['client_id'] ?? 0);
        $stats = [
            'Commandes en cours' => (int) $this->q("SELECT COUNT(*) FROM commandes WHERE deleted_at IS NULL AND statut IN ('draft', 'validated') {$orderFilter}")->fetchColumn(),
            'Commandes livrées' => (int) $this->q("SELECT COUNT(*) FROM commandes WHERE deleted_at IS NULL AND statut = 'delivered' {$orderFilter}")->fetchColumn(),
        ];
        if ($this->staff()) {
            $stats['Produits au catalogue'] = (int) $this->q('SELECT COUNT(*) FROM produits WHERE deleted_at IS NULL')->fetchColumn();
            $stats['Produits en rupture'] = (int) $this->q('SELECT COUNT(*) FROM produits WHERE deleted_at IS NULL AND stock = 0')->fetchColumn();
            $stats['Approvisionnements en cours'] = (int) $this->q("SELECT COUNT(*) FROM achats WHERE deleted_at IS NULL AND statut IN ('draft', 'ordered')")->fetchColumn();
            $stats['Ventes validées (MGA)'] = number_format((float) $this->q("SELECT COALESCE(SUM(total), 0) FROM commandes WHERE deleted_at IS NULL AND statut IN ('validated', 'delivered')")->fetchColumn(), 0, ',', ' ');
        }
        $this->view('Tableau de bord', 'dashboard', compact('stats'));
    }
}
