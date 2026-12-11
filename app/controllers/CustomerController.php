<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\SubmissionTokenModel;
use Flight;
use flight\Engine;

/**
 * Clients : liste, détail (A) ; création, modification, suppression, corbeille (B).
 * Chaque méthode commence par exigerDroit() : le contrôle est fait côté serveur,
 * sur les routes GET comme POST, même si le bouton est masqué dans l'interface.
 */
class CustomerController
{
	/** Route enregistrée avec le jeton du formulaire (protection contre les doublons). */
	private const ROUTE_CREATION = '/clients';

	private Engine $app;
	private CustomerModel $model;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new CustomerModel(Flight::db());
	}

	public function index(): void
	{
		$user = exigerDroit('clients.voir');
		memoriserListe('clients');

		$q = Flight::request()->query;
		$page      = max(1, (int)($q->page ?? 1));
		$recherche = trim((string)($q->q ?? ''));
		$tri       = (string)($q->tri ?? 'nom');
		$ordre     = (string)($q->ordre ?? 'ASC');
		$activite  = in_array($q->activite, ['actifs', 'inactifs'], true) ? (string)$q->activite : '';

		$resultat = $this->model->lister($page, PAR_PAGE, $recherche, $tri, $ordre, $activite);

		rendrePage(t('menu.clients'), rendreVue('customers/list', [
			'clients'   => $resultat['clients'],
			'total'     => $resultat['total'],
			'pages'     => $resultat['pages'],
			'page'      => $resultat['page'],
			'recherche' => $recherche,
			'tri'       => $tri,
			'ordre'     => strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC',
			'activite'  => $activite,
			'user'      => $user,
		]));
	}

	public function show(string $id): void
	{
		$user = exigerDroit('clients.voir');
		$client = $this->trouverOu404($id);

		rendrePage('Client : ' . $client['prenom'] . ' ' . $client['nom'], rendreVue('customers/show', [
			'client'   => $client,
			'ventes'   => $this->model->ventesDuClient((int)$id, pageDemandee()),
			'user'     => $user,
			'urlListe' => urlListe('clients', '/clients'),
		]));
	}

	public function createForm(): void
	{
		$user = exigerDroit('clients.creer');
		$this->afficherFormulaire(null, [], $user);
	}

	public function store(): void
	{
		$user = exigerDroit('clients.creer');
		verifierCsrf();

		// Même jeton qu'un envoi déjà enregistré : on renvoie vers le client existant
		$jetons = new SubmissionTokenModel(Flight::db());
		$jeton = jetonEnvoiRecu();
		$dejaCree = $jetons->resultat($jeton, (int)$user['id'], self::ROUTE_CREATION);
		if ($dejaCree !== null) {
			flash('info', t('flash.doublon_client'));
			terminerCreation('doublon', '/clients/' . $dejaCree);
		}
		if ($jeton === '' || !jetonEnvoiValide()) {
			// Jeton inconnu (page ouverte depuis trop longtemps) : impossible d'exclure un doublon
			flash('erreur', t('flash.formulaire_perime'));
			terminerCreation('doublon', '/clients/nouveau');
		}

		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData());

		// Validation du mot de passe si fourni
		$password = (string)(Flight::request()->data->password ?? '');
		$passwordConfirm = (string)(Flight::request()->data->password_confirm ?? '');

		if ($password !== '' || $passwordConfirm !== '') {
			$erreurs += self::validerMotDePasse($password, $passwordConfirm);
			// L'e-mail sert d'identifiant de connexion : sans lui, le compte web serait inutilisable
			if ($donnees['email'] === '' && !isset($erreurs['email'])) {
				$erreurs['email'] = 'Un e-mail est obligatoire pour créer un accès au site (il sert à se connecter).';
			}
		}

		if ($erreurs !== []) {
			if (requeteFetch()) {
				repondreJson(['statut' => 'erreur', 'message' => t('reseau.champs'), 'erreurs' => $erreurs], 422);
			}
			// Saisie conservée : on réaffiche le formulaire avec les valeurs saisies
			$this->app->response()->status(422);
			$this->afficherFormulaire($donnees, $erreurs, $user);
			return;
		}

		// Créer le client avec ou sans mot de passe
		$id = $jetons->creerUneFois($jeton, (int)$user['id'], self::ROUTE_CREATION, fn(): int => $password !== ''
			? $this->model->creerAvecMotDePasse($donnees, $password)
			: $this->model->creer($donnees));
		consommerJetonEnvoi();

		flash('succes', t('flash.client_cree', ['nom' => $donnees['prenom'] . ' ' . $donnees['nom']]));
		terminerCreation('ok', '/clients/' . $id); // redirection après POST (Post/Redirect/Get)
	}

	public function editForm(string $id): void
	{
		$user = exigerDroit('clients.modifier');
		$client = $this->trouverOu404($id);
		$this->afficherFormulaire($client, [], $user);
	}

	public function update(string $id): void
	{
		$user = exigerDroit('clients.modifier');
		verifierCsrf();
		$this->trouverOu404($id);

		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : modification déjà prise en compte.');
			rediriger('/clients/' . (int)$id);
		}

		// Mêmes règles de validation qu'à la création (une seule méthode valider())
		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData(), (int)$id);

		if ($erreurs !== []) {
			$donnees['id'] = (int)$id;
			$this->app->response()->status(422);
			$this->afficherFormulaire($donnees, $erreurs, $user);
			return;
		}

		consommerJetonEnvoi();
		$this->model->modifier((int)$id, $donnees);
		flash('succes', t('flash.client_modifie', ['nom' => $donnees['prenom'] . ' ' . $donnees['nom']]));
		rediriger('/clients/' . (int)$id);
	}

	public function confirmDelete(string $id): void
	{
		$user = exigerDroit('clients.supprimer');
		$client = $this->trouverOu404($id);

		rendrePage('Supprimer le client', rendreVue('customers/delete', [
			'client'  => $client,
			'nbVentes'=> $this->model->nombreVentes((int)$id),
			'user'    => $user,
		]));
	}

	public function destroy(string $id): void
	{
		// Contrôle du droit côté serveur sur la route POST (pas seulement le bouton caché)
		exigerDroit('clients.supprimer');
		verifierCsrf();
		$client = $this->trouverOu404($id);

		$this->model->supprimer((int)$id);
		// Le journal ne garde que le numéro du client : pas de donnée personnelle
		// qui resterait après une suppression définitive.
		journaliser('client_supprime', 'client', (int)$id);
		flash('succes', t('flash.client_corbeille', ['nom' => $client['prenom'] . ' ' . $client['nom']]));
		rediriger(urlListe('clients', '/clients'));
	}

	public function restore(string $id): void
	{
		exigerDroit('clients.restaurer');
		verifierCsrf();

		$client = $this->model->trouverSupprime((int)$id);
		if ($client === null) {
			pageErreur(404, 'Ce client n\'est pas dans la corbeille.', '/corbeille', 'Retour à la corbeille');
		}
		if (!$this->model->restaurer((int)$id)) {
			flash('erreur', 'Restauration impossible : un autre client utilise déjà l\'e-mail ' . $client['email'] . '.');
			rediriger('/corbeille');
		}
		journaliser('client_restaure', 'client', (int)$id);
		flash('succes', t('flash.client_restaure', ['nom' => $client['prenom'] . ' ' . $client['nom']]));
		rediriger('/clients/' . (int)$id);
	}

	/**
	 * Affiche le formulaire de changement de mot de passe pour un client.
	 */
	public function passwordForm(string $id): void
	{
		$user = exigerDroit('clients.mot_de_passe');
		$client = $this->exigerEmail($this->trouverOu404($id));

		rendrePage('Modifier le mot de passe', rendreVue('customers/password', [
			'client'   => $client,
			'user'     => $user,
			'urlListe' => urlListe('clients', '/clients'),
		]));
	}

	/**
	 * Traite le changement de mot de passe d'un client.
	 */
	public function updatePassword(string $id): void
	{
		$user = exigerDroit('clients.mot_de_passe');
		verifierCsrf();
		$client = $this->exigerEmail($this->trouverOu404($id));

		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : modification déjà prise en compte.');
			rediriger('/clients/' . (int)$id);
		}

		$password = (string)(Flight::request()->data->password ?? '');
		$passwordConfirm = (string)(Flight::request()->data->password_confirm ?? '');

		$erreurs = self::validerMotDePasse($password, $passwordConfirm);
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			rendrePage('Modifier le mot de passe', rendreVue('customers/password', [
				'client'   => $client,
				'erreurs'  => $erreurs,
				'user'     => $user,
				'urlListe' => urlListe('clients', '/clients'),
			]));
			return;
		}

		consommerJetonEnvoi();
		$this->model->mettreAJourMotDePasse((int)$id, $password);
		journaliser('mot_de_passe_client_modifie', 'client', (int)$id);
		flash('succes', 'Mot de passe du client « ' . $client['prenom'] . ' ' . $client['nom'] . ' » mis à jour.');
		rediriger('/clients/' . (int)$id);
	}

	/**
	 * Règles du mot de passe d'un compte web client (création et modification) :
	 * 8 à 72 caractères (72 = limite de bcrypt), confirmation identique.
	 */
	private static function validerMotDePasse(string $password, string $confirmation): array
	{
		$erreurs = [];
		if ($password === '') {
			$erreurs['password'] = 'Le mot de passe est obligatoire.';
		} elseif (mb_strlen($password) < 8) {
			$erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
		} elseif (strlen($password) > 72) {
			$erreurs['password'] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
		}
		if (!isset($erreurs['password']) && $password !== $confirmation) {
			$erreurs['password_confirm'] = 'Les mots de passe ne correspondent pas.';
		}
		return $erreurs;
	}

	/** Un compte web exige un e-mail (identifiant de connexion du client). */
	private function exigerEmail(array $client): array
	{
		if (trim((string)$client['email']) === '') {
			flash('erreur', 'Ce client n\'a pas d\'e-mail : ajoutez-en un (bouton « Modifier ») avant de lui donner un mot de passe.');
			rediriger('/clients/' . (int)$client['id']);
		}
		return $client;
	}

	private function afficherFormulaire(?array $client, array $erreurs, array $user): void
	{
		$estCreation = $client === null || !isset($client['id']);
		rendrePage(t($estCreation ? 'titre.nouveau_client' : 'titre.modifier_client'), rendreVue('customers/form', [
			'action'   => $estCreation ? '/clients' : '/clients/' . (int)$client['id'],
			'client'   => $client,
			'erreurs'  => $erreurs,
			'user'     => $user,
			'urlListe' => urlListe('clients', '/clients'),
		]));
	}

	private function trouverOu404(string $id): array
	{
		$client = $this->model->trouver((int)$id);
		if ($client === null) {
			pageErreur(404, 'Le client n° ' . (int)$id . ' n\'existe pas ou a été supprimé.', urlListe('clients', '/clients'), 'Retour à la liste des clients');
		}
		return $client;
	}
}
