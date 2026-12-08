<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\OrderModel;
use Flight;
use flight\Engine;

/**
 * Comptes clients du site web (panier, commandes en ligne).
 * Totalement séparés des comptes de l'équipe : un client se connecte avec la table
 * customers, l'équipe avec la table users (/connexion). On ne mélange jamais les deux.
 */
class CustomerAuthController
{
	private const MAX_TENTATIVES = 5;
	private const DUREE_BLOCAGE  = 15 * 60;

	private Engine $app;
	private CustomerModel $model;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new CustomerModel(Flight::db());
	}

	public function formulaireConnexion(): void
	{
		if (estClientConnecte()) {
			rediriger('/client/mon-compte');
		}
		$retour = cheminInterne(Flight::request()->query->retour ?? null, '/client/mon-compte');
		rendrePage('Connexion client', rendreVue('customer_auth/login', ['retour' => $retour, 'email' => '']));
	}

	public function connecter(): void
	{
		verifierCsrf();

		$data = Flight::request()->data;
		$email = strtolower(trim((string)($data->email ?? '')));
		$password = (string)($data->password ?? '');
		// Seul un chemin interne est accepté (pas de redirection vers un autre site)
		$retour = cheminInterne($data->retour ?? null, '/client/mon-compte');
		$pageConnexion = '/client/connexion?retour=' . urlencode($retour);

		// Limite simple de tentatives (même règle que pour l'équipe)
		$maintenant = time();
		$bloqueJusqua = (int)($_SESSION['client_locked_until'] ?? 0);
		if ($bloqueJusqua > $maintenant) {
			flash('erreur', 'Trop de tentatives. Réessayez dans ' . (int)ceil(($bloqueJusqua - $maintenant) / 60) . ' minute(s).');
			rediriger($pageConnexion);
		}
		if ($bloqueJusqua > 0) {
			$_SESSION['client_attempts'] = 0;
			$_SESSION['client_locked_until'] = 0;
		}

		$client = ($email !== '' && $password !== '') ? $this->model->verifierMotDePasse($email, $password) : null;
		if ($client === null) {
			$_SESSION['client_attempts'] = (int)($_SESSION['client_attempts'] ?? 0) + 1;
			if ($_SESSION['client_attempts'] >= self::MAX_TENTATIVES) {
				$_SESSION['client_locked_until'] = $maintenant + self::DUREE_BLOCAGE;
			}
			// Message générique : on ne dit jamais si l'e-mail existe
			flash('erreur', 'E-mail ou mot de passe incorrect.');
			rediriger($pageConnexion);
		}

		$_SESSION['client_attempts'] = 0;
		$_SESSION['client_locked_until'] = 0;
		connecterClient($client);
		flash('succes', 'Bienvenue ' . $client['prenom'] . ' !');
		rediriger($retour);
	}

	public function deconnecter(): void
	{
		verifierCsrf();
		demarrerSession();
		unset($_SESSION['client']);
		flash('succes', 'Vous avez été déconnecté.');
		rediriger('/');
	}

	public function formulaireInscription(): void
	{
		if (estClientConnecte()) {
			rediriger('/client/mon-compte');
		}
		rendrePage('Inscription client', rendreVue('customer_auth/register', ['donnees' => [], 'erreurs' => []]));
	}

	public function inscrire(): void
	{
		verifierCsrf();
		if (!jetonEnvoiValide()) {
			rediriger(estClientConnecte() ? '/client/mon-compte' : '/client/connexion');
		}

		$data = Flight::request()->data->getData();
		$data['email'] = strtolower(trim((string)($data['email'] ?? '')));
		$password = (string)($data['password'] ?? '');
		$passwordConfirm = (string)($data['password_confirm'] ?? '');

		// Mêmes règles que la fiche client saisie par l'équipe (une seule méthode valider())
		[$donnees, $erreurs] = $this->model->valider($data);
		if ($donnees['email'] === '') {
			$erreurs['email'] = 'L\'e-mail est obligatoire : il sert à vous connecter.';
		}
		if (strlen($password) < 8) {
			$erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
		} elseif (strlen($password) > 72) {
			$erreurs['password'] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
		}
		if ($password !== $passwordConfirm) {
			$erreurs['password_confirm'] = 'Les mots de passe ne correspondent pas.';
		}

		if ($erreurs !== []) {
			// Saisie conservée (sauf les mots de passe)
			$this->app->response()->status(422);
			rendrePage('Inscription client', rendreVue('customer_auth/register', ['donnees' => $donnees, 'erreurs' => $erreurs]));
			return;
		}

		consommerJetonEnvoi();
		$id = $this->model->creerAvecMotDePasse($donnees, $password);
		connecterClient(['id' => $id] + $donnees);

		flash('succes', 'Votre compte a été créé. Bienvenue ' . $donnees['prenom'] . ' !');
		rediriger(nombreArticlesPanier() > 0 ? '/panier' : '/client/mon-compte');
	}

	public function monCompte(): void
	{
		$client = $this->clientEnBase();
		rendrePage('Mon compte', rendreVue('customer_auth/account', [
			'client'    => $client,
			'commandes' => (new OrderModel(Flight::db()))->historiqueClient((int)$client['id']),
		]));
	}

	public function detailsCommande(string $orderId): void
	{
		$client = $this->clientEnBase();
		// La vente est cherchée PARMI celles du client : changer l'id dans l'URL ne montre rien d'autre
		$commande = (new OrderModel(Flight::db()))->trouver((int)$orderId, (int)$client['id']);
		if ($commande === null) {
			pageErreur(404, 'Cette commande n\'existe pas dans votre compte.', '/client/mon-compte', 'Retour à mon compte');
		}
		rendrePage('Commande #' . (int)$orderId, rendreVue('customer_auth/order_details', ['commande' => $commande]));
	}

	/**
	 * Client connecté, relu en base (si la fiche a été supprimée entre-temps, on ferme la session).
	 */
	private function clientEnBase(): array
	{
		$session = exigerClientConnecte();
		$client = $this->model->trouver((int)$session['id']);
		if ($client === null) {
			unset($_SESSION['client']);
			flash('erreur', 'Votre compte n\'est plus actif.');
			rediriger('/client/connexion');
		}
		return $client;
	}
}
