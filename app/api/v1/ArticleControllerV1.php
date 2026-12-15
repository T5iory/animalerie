<?php

namespace app\api\v1;

use app\api\Reponse;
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
		Reponse::ok($this->model->lister(1, PHP_INT_MAX, [])['articles']);
	}

	public function lire(string $id): void
	{
		Reponse::ok($this->model->trouver((int)$id));
	}
}
