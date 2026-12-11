<?php
namespace App\Controllers;

final class ProfileController extends BaseController
{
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

}
