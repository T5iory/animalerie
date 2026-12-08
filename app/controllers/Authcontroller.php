<?php

namespace app\controllers;

use app\models\Authmodels;
use Flight;
use flight\Engine;

class Authcontroller
{
    protected Engine $app;
    protected Authmodels $model;

    public function __construct($app)
    {
        $this->app = $app;
        $this->model = new Authmodels(Flight::db());

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function setFlash($type, $message)
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public function formulaire()
    {
        $success = Flight::request()->query->success ?? null;

        Flight::render('Inscription', [
            'errors' => [],
            'success' => false,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    public function inscrire()
    {
        $data = Flight::request()->data->getData();

        $nom = trim((string) ($data['nom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['confirmation'] ?? '');
        $csrfToken = (string) ($data['csrf_token'] ?? '');

        $errors = [];

        if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            $errors[] = 'La session du formulaire a expiré.';
        }

        if ($nom === '') {
            $errors[] = 'Le nom est obligatoire.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse e-mail invalide.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($password !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if ($email !== '' && $this->model->emailExiste(strtolower($email))) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (!empty($errors)) {
            Flight::render('Inscription', [
                'errors' => $errors,
                'success' => false,
                'nom' => $nom,
                'email' => $email,
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $this->model->inscrire($nom, strtolower($email), $passwordHash);

        $this->setFlash('success', 'Votre compte a été créé avec succès.');
        Flight::redirect('/inscription');
    }

    public function formulaireConnexion()
    {
        Flight::render('Connexion', [
            'error' => '',
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    public function connecter()
    {
        $data = Flight::request()->data->getData();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $csrfToken = (string) ($data['csrf_token'] ?? '');

        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = 0;
        }

        if (!isset($_SESSION['login_locked_until'])) {
            $_SESSION['login_locked_until'] = 0;
        }

        $maintenant = time();

        if ($_SESSION['login_locked_until'] > $maintenant) {
            $minutes = (int) (($_SESSION['login_locked_until'] - $maintenant + 59) / 60);
            $this->setFlash('error', 'Trop de tentatives. Réessayez dans ' . $minutes . ' minute(s).');
            Flight::render('Connexion', [
                'error' => '',
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
            return;
        }

        if ($_SESSION['login_locked_until'] > 0 && $_SESSION['login_locked_until'] <= $maintenant) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_locked_until'] = 0;
        }

        if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            $this->setFlash('error', 'Votre session a expiré. Rechargez la page.');
            Flight::render('Connexion', [
                'error' => '',
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
            return;
        }

        $user = $this->model->trouverParEmail($email);
        $motDePasseValide = $user && password_verify($password, $user['password_hash']);

        if (!$motDePasseValide) {
            $_SESSION['login_attempts']++;

            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_locked_until'] = time() + (15 * 60);
            }

            $this->setFlash('error', 'Identifiants incorrects.');
            Flight::render('Connexion', [
                'error' => '',
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
            return;
        }

        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_locked_until'] = 0;
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        $this->setFlash('success', 'Connexion réussie. Bienvenue ' . $user['nom'] . '.');
        Flight::redirect('/');
    }

    public function deconnecter()
    {
        $_SESSION = [];

        if (isset($_COOKIE[session_name()])) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 3600,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        Flight::redirect('/connexion');
    }
}
