<?php

namespace app\controllers;

use app\models\PasswordResetModel;
use flight\Engine;
use Flight;

/**
 * Mot de passe oublié (étape 1 du niveau 3), accessible sans connexion.
 * - Affichage des deux formulaires : B.
 * - Traitement des envois : A (tâches A5 et A6, méthodes demander() et reinitialiser()).
 */
class PasswordResetController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /mot-de-passe-oublie */
	public function formulaireDemande(): void
	{
		if (utilisateurConnecte() !== null) {
			rediriger(accueilEquipe());
		}
		$this->afficherDemande();
	}

	/** POST /mot-de-passe-oublie */
	public function demander(): void
	{
		verifierCsrf();
		exigerModule(PasswordResetModel::class);

		// À COMPLÉTER PAR A (A5) : limite de demandes, création du jeton, envoi du lien, puis
		// $this->afficherDemande(true) — le MÊME appel, que l'adresse existe ou non.
		pageErreur(503, 'Cette fonction n\'est pas encore en service.');
	}

	/** GET /reinitialiser/@jeton */
	public function formulaireReinitialisation(string $jeton): void
	{
		exigerModule(PasswordResetModel::class);
		$this->afficherReinitialisation($jeton, (new PasswordResetModel(Flight::db()))->etat($jeton));
	}

	/** POST /reinitialiser/@jeton */
	public function reinitialiser(string $jeton): void
	{
		verifierCsrf();
		exigerModule(PasswordResetModel::class);

		// À COMPLÉTER PAR A (A6) : contrôle du jeton, validation de « nouveau_mdp » et
		// « confirmation_mdp », transaction, journaliser(), puis retour vers /connexion.
		// En cas de refus : $this->afficherReinitialisation($jeton, $etat, $erreurs).
		pageErreur(503, 'Cette fonction n\'est pas encore en service.');
	}

	/**
	 * @param bool    $envoye  true : message neutre à la place du formulaire
	 * @param ?string $erreur  adresse mal écrite ou limite atteinte (jamais « adresse inconnue »)
	 */
	private function afficherDemande(bool $envoye = false, ?string $erreur = null, string $email = ''): void
	{
		if ($erreur !== null) {
			$this->app->response()->status(422);
		}
		rendrePage('Mot de passe oublié', rendreVue('auth/forgot', [
			'envoye' => $envoye,
			'erreur' => $erreur,
			'email'  => $email,
		]));
	}

	/**
	 * @param string               $etat     'valide', 'expire', 'utilise' ou 'inconnu'
	 * @param array<string,string> $erreurs  clés « nouveau_mdp » et « confirmation_mdp »
	 */
	private function afficherReinitialisation(string $jeton, string $etat, array $erreurs = []): void
	{
		if ($etat !== 'valide') {
			$this->app->response()->status(410);
		} elseif ($erreurs !== []) {
			$this->app->response()->status(422);
		}
		// Le jeton est dans l'adresse de la page : il ne doit pas partir dans l'en-tête Referer
		$this->app->response()->header('Referrer-Policy', 'no-referrer');
		rendrePage('Nouveau mot de passe', rendreVue('auth/reset', [
			'jeton'   => $jeton,
			'etat'    => $etat,
			'erreurs' => $erreurs,
		]));
	}
}
