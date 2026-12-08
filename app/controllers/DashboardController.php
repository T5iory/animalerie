<?php

namespace app\controllers;

use Flight;
use flight\Engine;

/**
 * Tableau de bord — partie AFFICHAGE et GRAPHIQUE (B).
 * Les requêtes sont fournies par A dans app\models\DashboardModel (contrat ci-dessous).
 *
 * Contrat attendu de A :
 *   new DashboardModel(PDO $db)
 *   ->donnees(int $jours): array{
 *       ca_jour: float,              // CA du jour, ventes « payée » uniquement
 *       nb_ventes_jour: int,         // ventes du jour hors « annulée »
 *       top_article: ?array{nom: string, quantite: int},  // sur la période
 *       ca_par_jour: list<array{jour: string 'AAAA-MM-JJ', total: float}>,  // période, ventes payées
 *       stock_bas: list<array{id: int, nom: string, stock: int}>,          // stock <= ProductModel::SEUIL_STOCK_BAS
 *   }
 */
class DashboardController
{
	/** Périodes proposées (liste blanche). */
	public const PERIODES = [7 => '7 derniers jours', 14 => '14 derniers jours', 30 => '30 derniers jours'];

	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		exigerDroit('tableau.voir');

		$jours = (int)(Flight::request()->query->jours ?? 7);
		if (!array_key_exists($jours, self::PERIODES)) {
			$jours = 7;
		}

		$classe = 'app\\models\\DashboardModel';
		if (!class_exists($classe)) {
			// État « données indisponibles » : on n'affiche ni page blanche ni erreur technique
			rendrePage('Tableau de bord', rendreVue('dashboard/index', ['donnees' => null, 'jours' => $jours]));
			return;
		}

		try {
			$donnees = (new $classe(Flight::db()))->donnees($jours);
		} catch (\Throwable $e) {
			error_log('Tableau de bord : ' . $e->getMessage());
			rendrePage('Tableau de bord', rendreVue('dashboard/index', ['donnees' => null, 'jours' => $jours, 'erreur' => true]));
			return;
		}

		$donnees['ca_par_jour'] = self::completerJours($donnees['ca_par_jour'] ?? [], $jours);

		rendrePage('Tableau de bord', rendreVue('dashboard/index', [
			'donnees'   => $donnees,
			'jours'     => $jours,
			'calculeLe' => date('d/m/Y à H:i'),
		]));
	}

	/**
	 * Une barre par jour, même les jours sans vente (sinon le graphique « saute » des jours).
	 */
	public static function completerJours(array $lignes, int $jours): array
	{
		$parJour = [];
		foreach ($lignes as $l) {
			$parJour[substr((string)$l['jour'], 0, 10)] = (float)$l['total'];
		}
		$resultat = [];
		for ($i = $jours - 1; $i >= 0; $i--) {
			$jour = date('Y-m-d', strtotime("-$i days"));
			$resultat[] = ['jour' => $jour, 'total' => $parJour[$jour] ?? 0.0];
		}
		return $resultat;
	}
}
