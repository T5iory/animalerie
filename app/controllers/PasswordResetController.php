<?php

namespace app\controllers;

use app\models\PasswordResetModel;
use app\models\UserModel;
use Flight;
use flight\Engine;

/**
 * Mot de passe oublié (étape 1 du niveau 3), accessible sans connexion.
 * - Affichage des deux formulaires : B. Traitement des envois : A.
 * - La réponse est la même que l'adresse soit connue ou non.
 */
class PasswordResetController
{
	/**
	 * Durée fixe de la réponse (millisecondes). Envoyer un lien prend plus de temps que ne rien
	 * faire : sans elle, un chronomètre révélerait quelles adresses ont un compte.
	 */
	private const DUREE_REPONSE = 300;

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
		$email = strtolower(trim((string)(Flight::request()->data->email ?? '')));
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$this->afficherDemande(false, 'Adresse e-mail invalide (exemple : prenom@patte.fr).', $email);
			return;
		}

		// Limite par session : elle ne dépend pas de l'adresse, on peut donc l'annoncer
		$recentes = array_filter($_SESSION['demandes_reinitialisation'] ?? [], fn(int $date) => $date > time() - 3600);
		if (count($recentes) >= MAX_LIENS_PAR_HEURE) {
			$this->afficherDemande(false, 'Trop de demandes : ' . MAX_LIENS_PAR_HEURE . ' par heure au maximum. Réessayez plus tard.', $email);
			return;
		}
		$_SESSION['demandes_reinitialisation'] = [...$recentes, time()];

		$debut = hrtime(true);
		// Limite par adresse : atteinte, on n'envoie rien mais on ne le dit pas, car le message
		// révélerait que le compte existe.
		$user = (new UserModel(Flight::db()))->trouverParEmail($email);
		$model = new PasswordResetModel(Flight::db());
		if ($user !== null && $model->demandesRecentes((int)$user['id']) < MAX_LIENS_PAR_HEURE) {
			envoyerEmail($user['email'], 'Réinitialisation de votre mot de passe', gabaritEmail(
				$user['nom'],
				'Vous avez demandé à choisir un nouveau mot de passe.',
				'/reinitialiser/' . $model->creer((int)$user['id']),
				VALIDITE_REINITIALISATION
			));
		}
		$ecoule = intdiv(hrtime(true) - $debut, 1000);
		usleep(max(0, self::DUREE_REPONSE * 1000 - $ecoule));
		$this->afficherDemande(true);
	}

	/** GET /reinitialiser/@jeton */
	public function formulaireReinitialisation(string $jeton): void
	{
		$this->afficherReinitialisation($jeton, (new PasswordResetModel(Flight::db()))->etat($jeton));
	}

	/** POST /reinitialiser/@jeton */
	public function reinitialiser(string $jeton): void
	{
		verifierCsrf();
		$model = new PasswordResetModel(Flight::db());
		$etat = $model->etat($jeton);
		if ($etat !== 'valide') {
			$this->afficherReinitialisation($jeton, $etat);
			return;
		}

		$nouveau = (string)(Flight::request()->data->nouveau_mdp ?? '');
		$erreurs = [];
		if (mb_strlen($nouveau) < 8) {
			$erreurs['nouveau_mdp'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
		} elseif (strlen($nouveau) > 72) {
			$erreurs['nouveau_mdp'] = 'Le nouveau mot de passe ne doit pas dépasser 72 caractères.';
		} elseif ($nouveau !== (string)(Flight::request()->data->confirmation_mdp ?? '')) {
			$erreurs['confirmation_mdp'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
		}
		if ($erreurs !== []) {
			$this->afficherReinitialisation($jeton, 'valide', $erreurs);
			return;
		}

		$userId = $model->reinitialiser($jeton, $nouveau);
		if ($userId === null) {
			// Le lien a servi entre le contrôle ci-dessus et l'enregistrement (double clic)
			$this->afficherReinitialisation($jeton, $model->etat($jeton));
			return;
		}
		journaliser('mot_de_passe_reinitialise', 'compte', $userId);
		flash('succes', 'Mot de passe modifié. Connectez-vous avec le nouveau.');
		rediriger('/connexion');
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
