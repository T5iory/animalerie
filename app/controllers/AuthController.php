<?php

namespace app\controllers;

use app\models\UserModel;
use Flight;
use flight\Engine;

class AuthController
{
	private Engine $app;
	private UserModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel(Flight::db());
	}

	public function formulaireConnexion(): void
	{
		if (utilisateurConnecte() !== null) {
			Flight::redirect('/clients');
		}
		rendrePage('Connexion', rendreVue('auth/login', ['erreur' => null, 'email' => '']));
	}

	public function connecter(): void
	{
		verifierCsrf();

		$email = trim((string)Flight::request()->data->email);
		$password = (string)Flight::request()->data->password;

		$user = $this->users->trouverParEmail($email);

		// Message générique : on ne révèle jamais si l'e-mail existe
		if ($user === null || !$this->users->verifierMotDePasse($user, $password)) {
			flash('erreur', 'E-mail ou mot de passe incorrect.');
			Flight::redirect('/connexion');
		}

		demarrerSession();
		// Régénération de l'identifiant de session après login (fixation)
		session_regenerate_id(true);
		$_SESSION['user'] = [
			'id'    => (int)$user['id'],
			'nom'   => $user['nom'],
			'email' => $user['email'],
			'role'  => $user['role'],
		];

		flash('succes', 'Bienvenue ' . $user['nom'] . ' !');
		Flight::redirect('/clients');
	}

	public function deconnecter(): void
	{
		demarrerSession();
		$_SESSION = [];
		if (ini_get('session.use_cookies')) {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
		}
		session_destroy();
		Flight::redirect('/connexion');
	}
}
