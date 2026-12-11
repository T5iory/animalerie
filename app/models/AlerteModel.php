<?php

namespace app\models;

use PDO;

/**
 * Alertes : stock bas et ventes en retard (A, partie 2, tâches A4 et A5).
 * Utilisé par le tableau de bord et par les notifications. Les conditions sont celles des
 * listes filtrées (/articles?stock=bas et /ventes?retard=1) : les nombres se recoupent.
 */
class AlerteModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function nombreStockBas(): int
	{
		return (int)$this->db->query(
			'SELECT COUNT(*) FROM products p WHERE p.deleted_at IS NULL AND ' . ProductModel::CONDITION_STOCK_BAS
		)->fetchColumn();
	}

	/** Articles en stock bas, triés par manque : les plus loin sous leur seuil d'abord. */
	public function stockBas(int $limite = PAR_PAGE): array
	{
		return $this->db->query(
			'SELECT p.id, p.nom, p.stock, p.seuil_alerte FROM products p
			 WHERE p.deleted_at IS NULL AND ' . ProductModel::CONDITION_STOCK_BAS . "
			 ORDER BY p.seuil_alerte - p.stock DESC, p.nom ASC
			 LIMIT $limite"
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function nombreRetards(): int
	{
		return (int)$this->db->query(
			'SELECT COUNT(*) FROM orders o WHERE o.deleted_at IS NULL AND ' . OrderModel::CONDITION_RETARD
		)->fetchColumn();
	}

	/** Ventes en retard, les plus anciennes d'abord. */
	public function retards(int $limite = PAR_PAGE): array
	{
		return $this->db->query(
			"SELECT o.id, o.created_at, o.total, c.prenom || ' ' || c.nom AS client
			 FROM orders o JOIN customers c ON c.id = o.customer_id
			 WHERE o.deleted_at IS NULL AND " . OrderModel::CONDITION_RETARD . "
			 ORDER BY o.created_at ASC, o.id ASC
			 LIMIT $limite"
		)->fetchAll(PDO::FETCH_ASSOC);
	}
}
