<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\ProductModel;
use Flight;
use flight\Engine;

/**
 * Corbeille (B, niveau 3) : clients et articles supprimés logiquement.
 * Chaque section n'apparaît que si le rôle a le droit de restaurer ce type d'élément.
 */
class TrashController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		$user = exigerConnexion();
		$voitClients = peut('clients.restaurer', $user);
		$voitArticles = peut('articles.gerer', $user);
		if (!$voitClients && !$voitArticles) {
			pageErreur(403, 'Votre rôle ne permet pas d\'accéder à la corbeille.');
		}

		rendrePage('Corbeille', rendreVue('trash/index', [
			// Deux listes sur la même page : chacune a son propre numéro de page
			'clients'  => $voitClients ? (new CustomerModel(Flight::db()))->listerSupprimes(pageDemandee('page_clients')) : null,
			'articles' => $voitArticles ? (new ProductModel(Flight::db()))->listerSupprimes(pageDemandee('page_articles')) : null,
		]));
	}
}
