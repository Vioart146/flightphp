<?php
namespace App\Controllers;

final class AuthController extends BaseController
{
    public function login(): void
    {
        if ($this->u) {
            $this->go('/dashboard');
        }
        $this->form('Connexion', [$this->field('email', 'Courriel', 'email'), $this->field('password', 'Mot de passe', 'password')], function (): void {
            $user = $this->one('SELECT * FROM utilisateurs WHERE courriel = ? AND actif = 1', [$this->val('email')]);
            $password = $_POST['password'] ?? null;
            $this->requireValue($user && is_string($password) && password_verify($password, $user['mot_de_passe_hash']), 'Identifiants incorrects.');
            session_regenerate_id(true);
            $_SESSION['uid'] = $user['id'];
            unset($_SESSION['csrf'], $_SESSION['used']);
            $this->go('/dashboard', 'Connexion réussie.');
        }, '/');
    }

    public function register(): void
    {
        if ($this->u) {
            $this->go('/dashboard');
        }
        $memberTypes = ['etudiant' => 'Étudiant', 'professeur' => 'Professeur', 'nettoyeur' => 'Personnel d’entretien', 'surveillant' => 'Surveillant'];
        $this->form('Inscription', [
            $this->field('first_name', 'Prénom'),
            $this->field('last_name', 'Nom'),
            $this->field('member_type', 'Type de membre', 'select', $memberTypes),
            $this->field('email', 'Courriel', 'email'),
            $this->field('password', 'Mot de passe', 'password'),
        ], function () use ($memberTypes): void {
            $first = $this->val('first_name');
            $last = $this->val('last_name');
            $email = $this->val('email');
            $type = $this->val('member_type');
            $password = $_POST['password'] ?? null;
            $this->requireValue($first !== '' && $last !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && isset($memberTypes[$type]) && is_string($password) && strlen($password) >= 10, 'Vérifiez votre nom, votre type de membre, votre courriel et votre mot de passe (10 caractères minimum).');
            $this->tx(function () use ($first, $last, $email, $type, $password): void {
                // Le rôle est fixé côté serveur : le formulaire ne reçoit jamais un rôle administratif.
                $this->q("INSERT INTO utilisateurs (courriel, mot_de_passe_hash, role) VALUES (?, ?, 'utilisateur')", [$email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) $this->db->lastInsertId();
                $this->q('INSERT INTO membres_ecole (utilisateur_id, prenom, nom, type_membre) VALUES (?, ?, ?, ?)', [$userId, $first, $last, $type]);
            });
            $this->go('/login', 'Compte créé.');
        }, '/');
    }

    public function logout(): void
    {
        $this->guard();
        $this->csrf();
        $_SESSION = [];
        session_destroy();
        $this->go('/');
    }

}
