<?php

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\ProfileModel;
use Flight;
use flight\Engine;

/**
 * Vérification de l'adresse e-mail : renvoi du lien (B), ouverture du lien (A).
 */
class EmailVerificationController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /verifier-email/@jeton : lien reçu par e-mail (connecté ou non). */
	public function confirmer(string $jeton): void
	{
		$resultat = (new EmailVerificationModel(Flight::db()))->confirmer($jeton);
		if ($resultat['etat'] === 'ok') {
			if ($resultat['changement']) {
				journaliser('email_modifie', 'compte', $resultat['user_id']);
			}
			flash('succes', $resultat['changement']
				? 'Nouvelle adresse confirmée : utilisez-la désormais pour vous connecter.'
				: 'Adresse e-mail vérifiée : toutes les fonctions de votre compte sont disponibles.');
		} else {
			flash('erreur', [
				'expire'  => 'Ce lien a expiré : il était valable ' . dureeLisible(VALIDITE_VERIFICATION) . '. Demandez-en un nouveau.',
				'utilise' => 'Ce lien a déjà servi ou a été remplacé par un lien plus récent.',
				'prise'   => 'Cette adresse est maintenant utilisée par un autre compte : votre adresse n\'a pas changé.',
			][$resultat['etat']] ?? 'Ce lien n\'est pas valide. Vérifiez que vous l\'avez copié en entier.');
		}
		rediriger(utilisateurConnecte() !== null ? '/profil' : '/connexion');
	}

	public function renvoyer(): void
	{
		$user = exigerConnexion();
		verifierCsrf();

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
