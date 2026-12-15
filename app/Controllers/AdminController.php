<?php
namespace App\Controllers;

final class AdminController extends BaseController
{
    public function accounts(): void
    {
        $this->guard('admin');
        $rows = $this->all("SELECT u.id, u.courriel AS email,
            CASE u.role_utilisateur WHEN 'administrateur' THEN 'admin' WHEN 'gestionnaire' THEN 'manager' ELSE 'user' END AS role,
            u.actif AS active, COALESCE(c.prenom, '') AS first_name, COALESCE(c.nom, '') AS last_name
            FROM utilisateurs u LEFT JOIN clients c ON c.utilisateur_id = u.id ORDER BY u.id");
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
            $this->q('UPDATE utilisateurs SET role_utilisateur = ?, actif = ? WHERE id = ?', [$roles[$role], (int) $active, $id]);
            $this->audit('utilisateurs', $id, 'rôle/état');
        });
        $this->go('/accounts', 'Compte modifié.');
    }

    public function settings(): void
    {
        $this->guard('admin');
        $settings = array_column($this->all('SELECT cle, valeur FROM parametres'), 'valeur', 'cle');
        $initial = ['shop_name' => $settings['nom_magasin'] ?? '', 'instructions' => $settings['instructions'] ?? ''];
        $fields = [$this->field('shop_name', 'Nom de la papeterie'), $this->field('instructions', 'Consignes', 'textarea')];
        $this->form('Paramètres', $fields, function (): void {
            foreach (['shop_name' => 'nom_magasin', 'instructions' => 'instructions'] as $input => $key) {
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
        $sql = "SELECT j.id, j.entite AS entity, j.entite_id AS entity_id, j.action_faite AS action, j.cree_le AS created_at, COALESCE(u.courriel, '—') AS actor FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id ORDER BY j.id DESC";
        $this->listing('Journal des actions', $sql, [], ['entity' => 'Entité', 'entity_id' => 'Identifiant', 'action' => 'Action', 'actor' => 'Compte', 'created_at' => 'Date'], '/history');
    }

}
