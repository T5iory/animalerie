<?php

namespace app\controllers;

use app\models\CategoryModel;
use Flight;
use flight\Engine;

/**
 * Catégories : réservées au gestionnaire.
 * Le « détail » d'une catégorie est la liste des articles filtrée sur elle (/articles?categorie=ID).
 */
class CategoryController
{
	private Engine $app;
	private CategoryModel $model;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new CategoryModel(Flight::db());
	}

	public function index(): void
	{
		$user = exigerDroit('categories.gerer');
		rendrePage(t('menu.categories'), rendreVue('categories/list', $this->model->listerAvecCompte(pageDemandee()) + ['user' => $user]));
	}

	public function createForm(): void
	{
		exigerDroit('categories.gerer');
		$this->afficherFormulaire(null, [], '');
	}

	public function store(): void
	{
		exigerDroit('categories.gerer');
		verifierCsrf();
		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : la catégorie n\'a pas été créée une deuxième fois.');
			rediriger('/categories');
		}
		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData());
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficherFormulaire(null, $erreurs, $donnees['nom']);
			return;
		}
		consommerJetonEnvoi();
		$this->model->creer($donnees);
		flash('succes', t('flash.categorie_creee', ['nom' => $donnees['nom']]));
		rediriger('/categories');
	}

	public function editForm(string $id): void
	{
		exigerDroit('categories.gerer');
		$categorie = $this->trouverOu404($id);
		$this->afficherFormulaire($categorie, [], $categorie['nom']);
	}

	public function update(string $id): void
	{
		exigerDroit('categories.gerer');
		verifierCsrf();
		$categorie = $this->trouverOu404($id);
		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : modification déjà prise en compte.');
			rediriger('/categories');
		}
		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData(), (int)$id);
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficherFormulaire($categorie, $erreurs, $donnees['nom']);
			return;
		}
		consommerJetonEnvoi();
		$this->model->modifier((int)$id, $donnees);
		flash('succes', t('flash.categorie_renommee', ['nom' => $donnees['nom']]));
		rediriger('/categories');
	}

	public function confirmDelete(string $id): void
	{
		exigerDroit('categories.gerer');
		$categorie = $this->trouverOu404($id);
		rendrePage('Supprimer la catégorie', rendreVue('categories/delete', [
			'categorie'  => $categorie,
			'nbArticles' => $this->model->nombreArticlesLies((int)$id),
		]));
	}

	public function destroy(string $id): void
	{
		exigerDroit('categories.gerer');
		verifierCsrf();
		$categorie = $this->trouverOu404($id);

		// Pas de cascade : on refuse plutôt que de laisser des articles sans catégorie
		if (!$this->model->supprimer((int)$id)) {
			flash('erreur', 'Impossible de supprimer « ' . $categorie['nom'] . ' » : des articles y sont encore rattachés. Déplacez-les d\'abord dans une autre catégorie.');
			rediriger('/categories');
		}
		journaliser('categorie_supprimee', 'categorie', (int)$id, ['nom' => $categorie['nom']]);
		flash('succes', t('flash.categorie_supprimee', ['nom' => $categorie['nom']]));
		rediriger('/categories');
	}

	private function afficherFormulaire(?array $categorie, array $erreurs, string $nom): void
	{
		rendrePage($categorie === null ? t('titre.nouvelle_categorie') : 'Modifier la catégorie', rendreVue('categories/form', [
			'categorie' => $categorie,
			'erreurs'   => $erreurs,
			'nom'       => $nom,
		]));
	}

	private function trouverOu404(string $id): array
	{
		$categorie = $this->model->trouver((int)$id);
		if ($categorie === null) {
			pageErreur(404, 'Cette catégorie n\'existe pas.', '/categories', 'Retour aux catégories');
		}
		return $categorie;
	}
}
