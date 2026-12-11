<?php

namespace app\controllers;

use app\models\PreferenceModel;
use app\models\UserModel;
use Flight;
use flight\Engine;

/**
 * Authentification du personnel (A) : inscription, connexion, déconnexion.
 * Logique reprise de la branche devTsiory (limite de tentatives, rôle imposé
 * à l'inscription, message générique), intégrée aux helpers et au layout communs.
 */
class AuthController
{
	/** Nombre d'échecs avant blocage, et durée du blocage (secondes) */
	private const MAX_TENTATIVES = 5;
	private const DUREE_BLOCAGE  = 15 * 60;

	private Engine $app;
	private UserModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel(Flight::db());
	}

	// ---------- Inscription ----------

	public function formulaireInscription(): void
	{
		if (utilisateurConnecte() !== null) {
			rediriger(accueilEquipe());
		}
		rendrePage('Inscription', rendreVue('auth/register', ['erreurs' => [], 'nom' => '', 'email' => '']));
	}

	public function inscrire(): void
	{
		verifierCsrf();

		$data = Flight::request()->data;
		$nom          = trim((string)($data->nom ?? ''));
		$email        = strtolower(trim((string)($data->email ?? '')));
		$password     = (string)($data->password ?? '');
		$confirmation = (string)($data->confirmation ?? '');

		$erreurs = [];
		if ($nom === '' || mb_strlen($nom) > 100) {
			$erreurs['nom'] = 'Le nom est obligatoire (100 caractères max).';
		}
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$erreurs['email'] = 'Adresse e-mail invalide.';
		} elseif ($this->users->emailExiste($email)) {
			$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
		}
		if (mb_strlen($password) < 8) {
			$erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
		} elseif (strlen($password) > 72) {
			// bcrypt ignore tout ce qui dépasse 72 octets : on refuse plutôt que de tronquer en silence
			$erreurs['password'] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
		}
		if ($password !== $confirmation) {
			$erreurs['confirmation'] = 'Les mots de passe ne correspondent pas.';
		}

		if ($erreurs !== []) {
			// Saisie conservée (sauf les mots de passe)
			$this->app->response()->status(422);
			rendrePage('Inscription', rendreVue('auth/register', ['erreurs' => $erreurs, 'nom' => $nom, 'email' => $email]));
			return;
		}

		// Le rôle n'est jamais lu dans le formulaire : il est imposé ici (pas d'auto-attribution)
		$id = $this->users->inscrire($nom, $email, password_hash($password, PASSWORD_DEFAULT));
		envoyerLienVerification(['id' => $id, 'nom' => $nom, 'email' => $email]);

		flash('succes', 'Votre compte a été créé. Un lien de vérification a été envoyé à ' . $email . '. Vous pouvez déjà vous connecter.');
		rediriger('/connexion');
	}

	// ---------- Connexion ----------

	public function formulaireConnexion(): void
	{
		if (utilisateurConnecte() !== null) {
			rediriger(accueilEquipe());
		}
		rendrePage('Connexion', rendreVue('auth/login', ['erreur' => null, 'email' => '']));
	}

	public function connecter(): void
	{
		verifierCsrf();

		$email    = strtolower(trim((string)Flight::request()->data->email));
		$password = (string)Flight::request()->data->password;

		// Limite simple de tentatives (par session)
		$maintenant = time();
		$bloqueJusqua = (int)($_SESSION['login_locked_until'] ?? 0);
		if ($bloqueJusqua > $maintenant) {
			$minutes = (int)ceil(($bloqueJusqua - $maintenant) / 60);
			flash('erreur', 'Trop de tentatives. Réessayez dans ' . $minutes . ' minute(s).');
			rediriger('/connexion');
		}
		if ($bloqueJusqua > 0) {
			// Blocage expiré : on repart de zéro
			$_SESSION['login_attempts'] = 0;
			$_SESSION['login_locked_until'] = 0;
		}

		$user = $this->users->trouverParEmail($email);

		// Message générique : on ne révèle jamais si l'e-mail existe
		if ($user === null || !$this->users->verifierMotDePasse($user, $password)) {
			$_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
			// E-mail tenté seulement, jamais le mot de passe. Compte visé s'il existe (admin seul le voit).
			$compteVise = $user === null ? null : (int)$user['id'];
			$details = ['email' => mb_substr($email, 0, 100)];
			journaliser('connexion_echouee', 'compte', $compteVise, $details);
			if ($_SESSION['login_attempts'] >= self::MAX_TENTATIVES) {
				$_SESSION['login_locked_until'] = $maintenant + self::DUREE_BLOCAGE;
				journaliser('connexion_bloquee', 'compte', $compteVise, $details);
			}
			flash('erreur', 'E-mail ou mot de passe incorrect.');
			rediriger('/connexion');
		}

		// Régénération de l'identifiant de session après login (fixation)
		session_regenerate_id(true);
		$_SESSION['login_attempts'] = 0;
		$_SESSION['login_locked_until'] = 0;
		$_SESSION['user'] = [
			'id'    => (int)$user['id'],
			'nom'   => $user['nom'],
			'email' => $user['email'],
			'role'  => $user['role'],
		];
		journaliser('connexion_reussie', 'compte', (int)$user['id']);

		// Préférences lues en base : on les retrouve depuis n'importe quel navigateur
		$_SESSION['preferences'] = (new PreferenceModel(Flight::db()))->lire((int)$user['id']);
		if ($user['email_verified_at'] !== null) {
			envoyerAlertesDuJour($user);
		}

		flash('succes', 'Bienvenue ' . $user['nom'] . ' !');
		rediriger(accueilEquipe());
	}

	// ---------- Déconnexion ----------

	public function deconnecter(): void
	{
		verifierCsrf();
		$_SESSION = [];
		if (ini_get('session.use_cookies')) {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
		}
		session_destroy();
		rediriger('/connexion');
	}
}
