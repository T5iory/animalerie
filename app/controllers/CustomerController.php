<?php

namespace app\controllers;

use app\models\CustomerModel;
use Flight;
use flight\Engine;

/**
 * Clients : liste, détail (A) ; création, modification, suppression, corbeille (B).
 * Chaque méthode commence par exigerDroit() : le contrôle est fait côté serveur,
 * sur les routes GET comme POST, même si le bouton est masqué dans l'interface.
 */
class CustomerController
{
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

		$resultat = $this->model->lister($page, 10, $recherche, $tri, $ordre, $activite);

		rendrePage('Clients', rendreVue('customers/list', [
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
			'ventes'   => $this->model->ventesDuClient((int)$id),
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

		// Double clic / renvoi du formulaire : le jeton a déjà servi, on n'enregistre pas deux fois
		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : le client n\'a pas été créé une deuxième fois.');
			rediriger(urlListe('clients', '/clients'));
		}

		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData());

		if ($erreurs !== []) {
			// Saisie conservée : on réaffiche le formulaire avec les valeurs saisies
			$this->app->response()->status(422);
			$this->afficherFormulaire($donnees, $erreurs, $user);
			return;
		}

		consommerJetonEnvoi();
		$id = $this->model->creer($donnees);
		flash('succes', 'Client « ' . $donnees['prenom'] . ' ' . $donnees['nom'] . ' » créé.');
		rediriger('/clients/' . $id); // redirection après POST (Post/Redirect/Get)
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
		flash('succes', 'Client « ' . $donnees['prenom'] . ' ' . $donnees['nom'] . ' » mis à jour.');
		rediriger('/clients/' . (int)$id);
	}

	public function confirmDelete(string $id): void
	{
		$user = exigerDroit('clients.supprimer');
		$client = $this->trouverOu404($id);

		rendrePage('Supprimer le client', rendreVue('customers/delete', [
			'client'  => $client,
			'nbVentes'=> count($this->model->ventesDuClient((int)$id)),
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
		flash('succes', 'Client « ' . $client['prenom'] . ' ' . $client['nom'] . ' » placé dans la corbeille. Ses ventes sont conservées.');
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
		flash('succes', 'Client « ' . $client['prenom'] . ' ' . $client['nom'] . ' » restauré.');
		rediriger('/clients/' . (int)$id);
	}

	private function afficherFormulaire(?array $client, array $erreurs, array $user): void
	{
		$estCreation = $client === null || !isset($client['id']);
		rendrePage($estCreation ? 'Nouveau client' : 'Modifier le client', rendreVue('customers/form', [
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
			pageErreur(404, 'Ce client n\'existe pas ou a été supprimé.', urlListe('clients', '/clients'), 'Retour à la liste des clients');
		}
		return $client;
	}
}
