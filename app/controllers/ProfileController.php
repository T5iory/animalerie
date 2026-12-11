<?php

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\PreferenceModel;
use app\models\ProfileModel;
use Flight;
use flight\Engine;

/**
 * Profil (B) : modifier ses informations et son mot de passe.
 * - Ancien mot de passe exigé pour changer de mot de passe ET pour changer d'e-mail
 *   (l'e-mail sert d'identifiant de connexion).
 * - Une nouvelle adresse ne remplace l'ancienne qu'après un clic sur le lien qu'elle a reçu.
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

		// Nouvelle adresse : elle reste en attente, l'ancienne garde son rôle d'identifiant.
		$confirmation = $emailChange && class_exists(EmailVerificationModel::class);
		if ($erreurs === [] && $confirmation && !envoyerLienVerification(['nom' => $d['nom']] + $user, $d['email'])) {
			$erreurs['email'] = 'Trop de demandes de confirmation. Réessayez dans une heure.';
		}

		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficher($user, $d, $erreurs, []);
			return;
		}

		if ($confirmation) {
			$this->model->modifierInfos((int)$user['id'], ['nom' => $d['nom'], 'email' => $user['email']]);
			flash('info', 'Confirmez la nouvelle adresse : un lien a été envoyé à ' . $d['email'] . '. D\'ici là, connectez-vous toujours avec ' . $user['email'] . '.');
			rediriger('/profil');
		}

		$this->model->modifierInfos((int)$user['id'], $d);
		// La session est mise à jour depuis la base ; le rôle reste celui de la base.
		demarrerSession();
		$_SESSION['user']['nom'] = $d['nom'];
		$_SESSION['user']['email'] = $d['email'];

		flash('succes', $emailChange ? 'Profil mis à jour. Utilisez désormais ' . $d['email'] . ' pour vous connecter.' : t('flash.profil_modifie'));
		rediriger('/profil');
	}

	public function updatePassword(): void
	{
		exigerDroit('profil.modifier');
		$session = exigerEmailVerifie();
		verifierCsrf();
		$user = $this->charger($session);

		[$nouveau, $erreurs] = $this->model->validerMotDePasse($user, Flight::request()->data->getData());
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficher($user, null, [], $erreurs);
			return;
		}

		$this->model->modifierMotDePasse((int)$user['id'], $nouveau);
		journaliser('mot_de_passe_modifie', 'compte', (int)$user['id']);
		demarrerSession();
		session_regenerate_id(true);
		flash('succes', t('flash.mot_de_passe_modifie'));
		rediriger('/profil');
	}

	/** Langue et notifications. L'identifiant vient de la session, jamais du formulaire. */
	public function updatePreferences(): void
	{
		$user = exigerDroit('profil.modifier');
		verifierCsrf();
		exigerModule(PreferenceModel::class);

		$data = Flight::request()->data;
		$langue = $data->langue;
		if (!is_string($langue) || !isset(LANGUES[$langue])) {
			flash('erreur', t('preferences.erreur'));
			rediriger('/profil#preferences');
		}
		$model = new PreferenceModel(Flight::db());
		$model->enregistrer((int)$user['id'], $langue, $data->notifications === '1');
		// Effet immédiat : la session reprend ce qui vient d'être écrit en base
		$_SESSION['preferences'] = $model->lire((int)$user['id']);

		flash('succes', t('flash.preferences'));
		rediriger('/profil#preferences');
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
		rendrePage(t('menu.profil'), rendreVue('profile/show', [
			'user'         => $user,
			'emailVerifie' => utilisateurConnecte()['email_verifie'] ?? false,
			'emailEnAttente' => class_exists(EmailVerificationModel::class) ? $this->model->adresseEnAttente((int)$user['id']) : null,
			'saisie'       => $saisie ?? ['nom' => $user['nom'], 'email' => $user['email']],
			'preferences'  => class_exists(PreferenceModel::class) ? (new PreferenceModel(Flight::db()))->lire((int)$user['id']) : null,
			'erreursInfos' => $erreursInfos,
			'erreursMdp'   => $erreursMdp,
		]));
	}
}
