<?php

namespace app\controllers;

use app\models\DashboardModel;
use Flight;
use flight\Engine;

/**
 * Tableau de bord — affichage et graphique (B), requêtes dans DashboardModel (A).
 * Les chiffres sont recalculés à chaque ouverture : 4 petites requêtes agrégées
 * (indexées sur orders.created_at), donc sans coût notable pour la taille du magasin.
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

		try {
			$donnees = (new DashboardModel(Flight::db()))->donnees($jours);
		} catch (\Throwable $e) {
			// Pas de détail technique à l'écran : il part dans le journal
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
