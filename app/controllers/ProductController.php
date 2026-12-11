<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\models\ProductModel;
use Flight;
use flight\Engine;

/**
 * Articles : consultation (vendeur, gestionnaire), gestion (gestionnaire).
 */
class ProductController
{
	private Engine $app;
	private ProductModel $model;
	private CategoryModel $categories;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new ProductModel(Flight::db());
		$this->categories = new CategoryModel(Flight::db());
	}

	public function index(): void
	{
		$user = exigerDroit('articles.voir');
		memoriserListe('articles');

		$q = Flight::request()->query;
		$filtres = [
			'q'         => trim((string)($q->q ?? '')),
			'categorie' => max(0, (int)($q->categorie ?? 0)),
			'stock_bas' => $q->stock === 'bas',
		];
		$tri   = array_key_exists((string)$q->tri, ProductModel::COLONNES_TRI) ? (string)$q->tri : 'nom';
		$ordre = strtoupper((string)($q->ordre ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

		$resultat = $this->model->lister(pageDemandee(), PAR_PAGE, $filtres, $tri, $ordre);

		rendrePage(t('menu.articles'), rendreVue('products/list', $resultat + [
			'filtres'    => $filtres,
			'tri'        => $tri,
			'ordre'      => $ordre,
			'categories' => $this->categories->listerSimple(),
			'user'       => $user,
		]));
	}

	public function show(string $id): void
	{
		$user = exigerDroit('articles.voir');
		$article = $this->trouverOu404($id);

		rendrePage($article['nom'], rendreVue('products/show', [
			'article'  => $article,
			'ventes'   => $this->model->dernieresVentes((int)$id, pageDemandee()),
			'user'     => $user,
			'urlListe' => urlListe('articles', '/articles'),
		]));
	}

	public function createForm(): void
	{
		$user = exigerDroit('articles.gerer');
		$categorie = (int)(Flight::request()->query->categorie ?? 0);
		$article = ['disponible' => 1, 'category_id' => $categorie ?: ''];
		if (ProductModel::seuilParArticle(Flight::db())) {
			$article['seuil_alerte'] = ProductModel::SEUIL_PAR_DEFAUT;
		}
		$this->afficherFormulaire($article, [], $user, true);
	}

	public function store(): void
	{
		$user = exigerDroit('articles.gerer');
		verifierCsrf();
		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : l\'article n\'a pas été créé une deuxième fois.');
			rediriger(urlListe('articles', '/articles'));
		}

		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData(), $this->categories->ids());
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->afficherFormulaire($donnees, $erreurs, $user, true);
			return;
		}

		consommerJetonEnvoi();
		$id = $this->model->creer($donnees);
		flash('succes', t('flash.article_cree', ['nom' => $donnees['nom']]));
		rediriger('/articles/' . $id);
	}

	public function editForm(string $id): void
	{
		$user = exigerDroit('articles.gerer');
		$article = $this->trouverOu404($id);
		$this->afficherFormulaire($article, [], $user, false);
	}

	public function update(string $id): void
	{
		$user = exigerDroit('articles.gerer');
		verifierCsrf();
		$this->trouverOu404($id);
		if (!jetonEnvoiValide()) {
			flash('succes', 'Ce formulaire a déjà été envoyé : modification déjà prise en compte.');
			rediriger('/articles/' . (int)$id);
		}

		[$donnees, $erreurs] = $this->model->valider(Flight::request()->data->getData(), $this->categories->ids());
		if ($erreurs !== []) {
			$donnees['id'] = (int)$id;
			$this->app->response()->status(422);
			$this->afficherFormulaire($donnees, $erreurs, $user, false);
			return;
		}

		consommerJetonEnvoi();
		$this->model->modifier((int)$id, $donnees);
		flash('succes', t('flash.article_modifie', ['nom' => $donnees['nom']]));
		rediriger('/articles/' . (int)$id);
	}

	public function confirmDelete(string $id): void
	{
		$user = exigerDroit('articles.gerer');
		$article = $this->trouverOu404($id);
		rendrePage('Supprimer l\'article', rendreVue('products/delete', [
			'article'  => $article,
			'nbVentes' => $this->model->nombreVentes((int)$id),
			'user'     => $user,
		]));
	}

	public function destroy(string $id): void
	{
		exigerDroit('articles.gerer');
		verifierCsrf();
		$article = $this->trouverOu404($id);

		$this->model->supprimer((int)$id);
		journaliser('article_supprime', 'article', (int)$id, ['nom' => $article['nom']]);
		flash('succes', t('flash.article_corbeille', ['nom' => $article['nom']]));
		rediriger(urlListe('articles', '/articles'));
	}

	public function restore(string $id): void
	{
		exigerDroit('articles.gerer');
		verifierCsrf();
		$article = $this->model->trouverSupprime((int)$id);
		if ($article === null || !$this->model->restaurer((int)$id)) {
			pageErreur(404, 'Cet article n\'est pas dans la corbeille.', '/corbeille', 'Retour à la corbeille');
		}
		journaliser('article_restaure', 'article', (int)$id, ['nom' => $article['nom']]);
		flash('succes', t('flash.article_restaure', ['nom' => $article['nom']]));
		rediriger('/articles/' . (int)$id);
	}

	private function afficherFormulaire(array $article, array $erreurs, array $user, bool $estCreation): void
	{
		rendrePage(t($estCreation ? 'titre.nouvel_article' : 'titre.modifier_article'), rendreVue('products/form', [
			'article'     => $article,
			'erreurs'     => $erreurs,
			'estCreation' => $estCreation,
			'action'      => $estCreation ? '/articles' : '/articles/' . (int)$article['id'],
			'categories'  => $this->categories->listerSimple(),
			'urlListe'    => urlListe('articles', '/articles'),
			'user'        => $user,
		]));
	}

	private function trouverOu404(string $id): array
	{
		$article = $this->model->trouver((int)$id);
		if ($article === null) {
			pageErreur(404, 'Cet article n\'existe pas ou a été supprimé.', urlListe('articles', '/articles'), 'Retour aux articles');
		}
		return $article;
	}
}
