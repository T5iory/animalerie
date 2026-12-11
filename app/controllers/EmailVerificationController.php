<?php

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\ProfileModel;
use Flight;
use flight\Engine;

/**
 * Vérification de l'adresse e-mail (B) : renvoi du lien.
 * L'ouverture du lien (GET /verifier-email/@jeton) est traitée par A (tâches A8 et A9).
 */
class EmailVerificationController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function renvoyer(): void
	{
		$user = exigerConnexion();
		verifierCsrf();
		exigerModule(EmailVerificationModel::class);

		// Changement d'adresse en cours : le lien repart vers la nouvelle adresse, lue en base
		$enAttente = (new ProfileModel(Flight::db()))->adresseEnAttente((int)$user['id']);
		if ($user['email_verifie'] && $enAttente === null) {
			flash('info', 'Votre adresse e-mail est déjà vérifiée.');
		} elseif (envoyerLienVerification($user, $enAttente)) {
			flash('succes', 'Un nouveau lien a été envoyé à ' . ($enAttente ?? $user['email']) . '. Le lien précédent ne fonctionne plus.');
		} else {
			flash('erreur', 'Trop de demandes : ' . MAX_LIENS_PAR_HEURE . ' liens par heure au maximum. Réessayez plus tard.');
		}
		rediriger('/profil');
	}
}
