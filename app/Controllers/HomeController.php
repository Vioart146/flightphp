<?php
namespace App\Controllers;

final class HomeController extends BaseController
{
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

}
