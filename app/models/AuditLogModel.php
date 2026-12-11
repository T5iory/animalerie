<?php

namespace app\models;

use PDO;

/**
 * Lecture du journal des actions sensibles (A, tâche A11). L'écriture est faite par
 * journaliser() ; aucune méthode ne modifie ni ne supprime une ligne.
 */
class AuditLogModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Liste paginée, de la plus récente à la plus ancienne.
	 *
	 * @param array{action?:string,utilisateur?:int|string,du?:string,au?:string} $filtres  dates AAAA-MM-JJ
	 * @return array{lignes:list<array>, total:int, pages:int, page:int, offset:int}
	 */
	public function lister(int $page, int $parPage, array $filtres): array
	{
		$where = '1 = 1';
		$params = [];
		// Liste blanche : une action inconnue est ignorée
		if (isset(ACTIONS_JOURNAL[$filtres['action'] ?? ''])) {
			$where .= ' AND a.action = ?';
			$params[] = $filtres['action'];
		}
		if ((int)($filtres['utilisateur'] ?? 0) > 0) {
			$where .= ' AND a.user_id = ?';
			$params[] = (int)$filtres['utilisateur'];
		}
		// Comparaison directe (et non date(created_at) = …) : l'index sur created_at est utilisable
		if (($filtres['du'] ?? '') !== '') {
			$where .= ' AND a.created_at >= ?';
			$params[] = $filtres['du'] . ' 00:00:00';
		}
		if (($filtres['au'] ?? '') !== '') {
			$where .= ' AND a.created_at <= ?';
			$params[] = $filtres['au'] . ' 23:59:59';
		}

		$stmt = $this->db->prepare("SELECT COUNT(*) FROM audit_log a WHERE $where");
		$stmt->execute($params);
		$bornes = bornesPage((int)$stmt->fetchColumn(), $page, $parPage);

		$stmt = $this->db->prepare(
			"SELECT a.id, a.action, a.cible_type, a.cible_id, a.details, a.ip, a.created_at, u.nom AS utilisateur
			 FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
			 WHERE $where
			 ORDER BY a.created_at DESC, a.id DESC
			 LIMIT $parPage OFFSET {$bornes['offset']}"
		);
		$stmt->execute($params);
		return ['lignes' => $stmt->fetchAll(PDO::FETCH_ASSOC)] + $bornes;
	}
}
