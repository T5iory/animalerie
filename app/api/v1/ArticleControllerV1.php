<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\CategoryModel;
use app\models\ProductModel;
use Flight;

/**
 * API v1 des articles. Format figé : des clients l'utilisent déjà.
 */
class ArticleControllerV1
{
	private ProductModel $model;

	public function __construct()
	{
		$this->model = new ProductModel(Flight::db());
	}

	/** Tous les articles, par nom : la v1 n'a ni pagination ni filtre. */
	public function lister(): void
	{
		$articles = $this->model->lister(1, PHP_INT_MAX, [])['articles'];
		$liste = [];
		foreach ($articles as $article) {
			$liste[] = ArticlePresenterV1::presenter($article);
		}
		Reponse::ok($liste);
	}

	public function lire(string $id): void
	{
		$article = $this->trouverOu404((int)$id);
		if ($article !== null) {
			Reponse::ok(ArticlePresenterV1::presenter($article));
		}
	}

	public function creer(): void
	{
		$donnees = $this->lireDonnees();
		if ($donnees === null) {
			return;
		}
		$id = $this->model->creer($donnees);
		Flight::response()->header('Location', '/api/v1/articles/' . $id);
		Reponse::ok(ArticlePresenterV1::presenter($this->model->trouver($id)), 201);
	}

	/** Remplacement complet : tous les champs sont attendus, comme à la création. */
	public function modifier(string $id): void
	{
		if ($this->trouverOu404((int)$id) === null) {
			return;
		}
		$donnees = $this->lireDonnees();
		if ($donnees === null) {
			return;
		}
		$this->model->modifier((int)$id, $donnees);
		Reponse::ok(ArticlePresenterV1::presenter($this->model->trouver((int)$id)));
	}

	/** Suppression logique : l'article part dans la corbeille du site. */
	public function supprimer(string $id): void
	{
		$article = $this->trouverOu404((int)$id);
		if ($article === null) {
			return;
		}
		$this->model->supprimer((int)$id);
		journaliser('article_supprime', 'article', (int)$id, ['nom' => $article['nom']]);
		Reponse::vide();
	}

	public function verbeInterdit(): void
	{
		Reponse::erreurV1('Verbe non autorisé', 405);
	}

	/** Corps JSON validé par le modèle, ou null après avoir répondu 400. */
	private function lireDonnees(): ?array
	{
		$corps = json_decode(Flight::request()->getBody(), true);
		if (!is_array($corps)) {
			Reponse::erreurV1('Corps JSON invalide', 400);
			return null;
		}
		[$donnees, $erreurs] = $this->model->valider($corps, (new CategoryModel(Flight::db()))->ids());
		// Format v1 : un seul message, celui de la première erreur
		foreach ($erreurs as $champ => $message) {
			Reponse::erreurV1($champ . ' : ' . $message, 400);
			return null;
		}
		return $donnees;
	}

	/** Article, ou null après avoir répondu 404. */
	private function trouverOu404(int $id): ?array
	{
		$article = $this->model->trouver($id);
		if ($article === null) {
			Reponse::erreurV1('Article introuvable', 404);
		}
		return $article;
	}
}
