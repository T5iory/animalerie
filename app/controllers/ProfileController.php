<?php

namespace app\controllers;

use app\models\ProfileModel;
use Flight;
use flight\Engine;

/**
 * Profil (B) : modifier ses informations et son mot de passe.
 * - Ancien mot de passe exigé pour changer de mot de passe ET pour changer d'e-mail
 *   (l'e-mail sert d'identifiant de connexion).
 * - Le rôle est affiché mais jamais modifiable : il n'est lu dans aucune donnée envoyée.
 */
class ProfileController
{
	private Engine $app;
	private ProfileModel $model;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new ProfileModel(Flight::db());
	}

	public function show(): void
	{
		$session = exigerDroit('profil.modifier');
		$this->afficher($this->charger($session), null, [], []);
	}

	public function updateInfos(): void
	{
		$session = exigerDroit('profil.modifier');
		verifierCsrf();
		$user = $this->charger($session);
		$data = Flight::request()->data->getData();

		[$d, $erreurs] = $this->model->validerInfos($data, (int)$user['id']);

		$emailChange = strcasecmp($d['email'], $user['email']) !== 0;
		if ($emailChange && !password_verify((string)($data['mdp_confirmation_email'] ?? ''), $user['password_hash'])) {
			$erreurs['mdp_confirmation_email'] = 'Pour changer d\'e-mail, saisissez votre mot de passe actuel.';
		}

		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficher($user, $d, $erreurs, []);
			return;
		}

		$this->model->modifierInfos((int)$user['id'], $d);
		// La session est mise à jour depuis la base ; le rôle reste celui de la base.
		demarrerSession();
		$_SESSION['user']['nom'] = $d['nom'];
		$_SESSION['user']['email'] = $d['email'];

		flash('succes', $emailChange ? 'Profil mis à jour. Utilisez désormais ' . $d['email'] . ' pour vous connecter.' : 'Profil mis à jour.');
		rediriger('/profil');
	}

	public function updatePassword(): void
	{
		$session = exigerDroit('profil.modifier');
		verifierCsrf();
		$user = $this->charger($session);

		[$nouveau, $erreurs] = $this->model->validerMotDePasse($user, Flight::request()->data->getData());
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficher($user, null, [], $erreurs);
			return;
		}

		$this->model->modifierMotDePasse((int)$user['id'], $nouveau);
		demarrerSession();
		session_regenerate_id(true);
		flash('succes', 'Mot de passe modifié.');
		rediriger('/profil');
	}

	private function charger(array $session): array
	{
		$user = $this->model->trouver((int)$session['id']);
		if ($user === null) {
			// Compte supprimé entre-temps : on ferme la session
			demarrerSession();
			$_SESSION = [];
			flash('erreur', 'Votre compte n\'existe plus. Reconnectez-vous.');
			rediriger('/connexion');
		}
		return $user;
	}

	private function afficher(array $user, ?array $saisie, array $erreursInfos, array $erreursMdp): void
	{
		rendrePage('Mon profil', rendreVue('profile/show', [
			'user'         => $user,
			'saisie'       => $saisie ?? ['nom' => $user['nom'], 'email' => $user['email']],
			'erreursInfos' => $erreursInfos,
			'erreursMdp'   => $erreursMdp,
		]));
	}
}
