<?php
namespace App\Controllers;

final class ProfileController extends BaseController
{
    public function profile(): void
    {
        $this->guard();
        $client = !empty($this->u['client_id']) ? $this->find('clients', (int) $this->u['client_id']) : null;
        $initial = ['email' => $this->u['email']];
        $fields = [$this->field('email', 'Courriel', 'email')];
        if ($client) {
            $initial += ['first_name' => $client['prenom'], 'last_name' => $client['nom'], 'telephone' => $client['telephone'] ?? '', 'adresse' => $client['adresse'] ?? ''];
            array_unshift($fields, $this->field('first_name', 'Prénom'), $this->field('last_name', 'Nom'));
            $fields[] = $this->field('telephone', 'Téléphone');
            $fields[] = $this->field('adresse', 'Adresse', 'textarea');
        }
        $fields[] = $this->field('current', 'Mot de passe actuel', 'password');
        $fields[] = $this->field('password', 'Nouveau mot de passe (facultatif)', 'password');
        $this->form('Mon profil', $fields, function () use ($client): void {
            $password = $_POST['password'] ?? '';
            $current = $_POST['current'] ?? '';
            $this->requireValue(is_string($current) && password_verify($current, $this->u['password_hash']), 'Mot de passe actuel incorrect.');
            $validName = !$client || ($this->val('first_name') !== '' && $this->val('last_name') !== '');
            $this->requireValue($validName && filter_var($this->val('email'), FILTER_VALIDATE_EMAIL) && is_string($password) && ($password === '' || strlen($password) >= 10), 'Vérifiez les champs.');
            $this->tx(function () use ($password): void {
                if (!empty($this->u['client_id'])) {
                    $this->q('UPDATE clients SET prenom = ?, nom = ?, courriel = ?, telephone = ?, adresse = ? WHERE id = ?', [$this->val('first_name'), $this->val('last_name'), $this->val('email'), $this->val('telephone'), $this->val('adresse'), $this->u['client_id']]);
                }
                $hash = $password === '' ? $this->u['password_hash'] : password_hash($password, PASSWORD_DEFAULT);
                $this->q('UPDATE utilisateurs SET courriel = ?, mot_de_passe_hash = ? WHERE id = ?', [$this->val('email'), $hash, $this->u['id']]);
                $this->audit('utilisateurs', (int) $this->u['id'], 'profil');
            });
            $this->go('/profile', 'Profil mis à jour.');
        }, '/dashboard', $initial);
    }

}
