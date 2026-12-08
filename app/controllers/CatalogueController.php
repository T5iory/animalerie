<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\models\ProductModel;
use Flight;
use flight\Engine;

/**
 * Accueil public (B) : le visiteur consulte les articles proposés sans se connecter.
 * Lecture seule : aucun achat en ligne, la vente est enregistrée en boutique par l'équipe.
 */
class CatalogueController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		// Un membre de l'équipe connecté garde son point d'entrée habituel
		if (utilisateurConnecte() !== null) {
			rediriger(accueilEquipe());
		}

		$q = Flight::request()->query;
		$filtres = [
			'q'         => trim((string)($q->q ?? '')),
			'categorie' => max(0, (int)($q->categorie ?? 0)),
			'en_vente'  => true,
		];
		$resultat = (new ProductModel(Flight::db()))->lister((int)($q->page ?? 1), 12, $filtres);

		rendrePage('Accueil', rendreVue('accueil', $resultat + [
			'filtres'    => $filtres,
			'categories' => (new CategoryModel(Flight::db()))->listerSimple(),
		]));
	}
}
