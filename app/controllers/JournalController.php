<?php

namespace app\controllers;

use app\models\AuditLogModel;
use Flight;
use flight\Engine;
use PDO;

/**
 * Journal des actions sensibles : écran réservé à l'administrateur (B).
 * Les lignes viennent d'AuditLogModel::lister() (A). Le journal se lit, il ne se modifie pas.
 */
class JournalController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		exigerDroit('journal.voir');
		exigerModule(AuditLogModel::class);

		$q = Flight::request()->query;
		$filtres = [
			'action'      => isset(ACTIONS_JOURNAL[(string)$q->action]) ? (string)$q->action : '',
			'utilisateur' => max(0, (int)($q->utilisateur ?? 0)) ?: '',
			'du'          => SaleController::date((string)($q->du ?? '')),
			'au'          => SaleController::date((string)($q->au ?? '')),
		];
		$db = Flight::db();

		rendrePage(t('menu.journal'), rendreVue('admin/journal', (new AuditLogModel($db))->lister(pageDemandee(), PAR_PAGE, $filtres) + [
			'filtres'      => $filtres,
			'utilisateurs' => $db->query('SELECT id, nom, email FROM users ORDER BY nom, id')->fetchAll(PDO::FETCH_ASSOC),
		]));
	}
}
