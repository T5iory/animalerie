<?php

namespace app\models;

use PDO;

/**
 * Requêtes du tableau de bord (A). L'affichage est fait par DashboardController (B).
 *
 * Règles communes, identiques à celles de la liste des ventes (/ventes) pour que
 * les chiffres se recoupent :
 * - chiffre d'affaires = ventes « payée » uniquement ;
 * - nombre de ventes et article le plus vendu = toutes les ventes sauf « annulée » ;
 * - les ventes supprimées (deleted_at) ne sont jamais comptées.
 * Chaque indicateur est une seule requête agrégée : la base calcule, PHP n'additionne rien.
 */
class DashboardModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function donnees(int $jours): array
	{
		$jours = max(1, $jours);
		// Premier jour de la période (inclus) : aujourd'hui et les $jours - 1 jours précédents
		$debut = date('Y-m-d', strtotime('-' . ($jours - 1) . ' days'));
		$aujourdhui = date('Y-m-d');

		$stmt = $this->db->prepare(
			"SELECT COALESCE(SUM(CASE WHEN statut = 'payee' THEN total END), 0) AS ca,
			        COUNT(CASE WHEN statut <> 'annulee' THEN 1 END) AS nb
			 FROM orders WHERE deleted_at IS NULL AND date(created_at) = ?"
		);
		$stmt->execute([$aujourdhui]);
		$jour = $stmt->fetch(PDO::FETCH_ASSOC);

		// Période choisie : CA des ventes payées + ventes en attente (en cours, à encaisser)
		$stmt = $this->db->prepare(
			"SELECT COALESCE(SUM(CASE WHEN statut = 'payee' THEN total END), 0) AS ca,
			        COUNT(CASE WHEN statut = 'en_cours' THEN 1 END) AS en_attente,
			        COALESCE(SUM(CASE WHEN statut = 'en_cours' THEN total END), 0) AS montant_attente
			 FROM orders WHERE deleted_at IS NULL AND date(created_at) BETWEEN ? AND ?"
		);
		$stmt->execute([$debut, $aujourdhui]);
		$periode = $stmt->fetch(PDO::FETCH_ASSOC);

		$stmt = $this->db->prepare(
			"SELECT p.id, p.nom, SUM(l.quantite) AS quantite
			 FROM order_lines l
			 JOIN orders o ON o.id = l.order_id
			 JOIN products p ON p.id = l.product_id
			 WHERE o.deleted_at IS NULL AND o.statut <> 'annulee' AND date(o.created_at) >= ?
			 GROUP BY p.id, p.nom
			 ORDER BY quantite DESC, p.nom ASC
			 LIMIT 1"
		);
		$stmt->execute([$debut]);
		$top = $stmt->fetch(PDO::FETCH_ASSOC);

		$stmt = $this->db->prepare(
			"SELECT date(created_at) AS jour, SUM(total) AS total
			 FROM orders
			 WHERE deleted_at IS NULL AND statut = 'payee' AND date(created_at) >= ?
			 GROUP BY date(created_at)
			 ORDER BY jour"
		);
		$stmt->execute([$debut]);
		$caParJour = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$stmt = $this->db->prepare(
			'SELECT id, nom, stock FROM products
			 WHERE deleted_at IS NULL AND stock <= ?
			 ORDER BY stock ASC, nom ASC
			 LIMIT ' . PAR_PAGE
		);
		$stmt->execute([ProductModel::SEUIL_STOCK_BAS]);
		$stockBas = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND stock <= ?');
		$stmt->execute([ProductModel::SEUIL_STOCK_BAS]);
		$nbStockBas = (int)$stmt->fetchColumn();

		$stmt = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND statut = 'en_cours'");
		$stmt->execute();
		$nbAttente = (int)$stmt->fetchColumn();

		return [
			'ca_jour'        => (float)$jour['ca'],
			'nb_ventes_jour' => (int)$jour['nb'],
			'ca_periode'     => (float)$periode['ca'],
			'en_attente'     => (int)$periode['en_attente'],
			'montant_attente'=> (float)$periode['montant_attente'],
			'top_article'    => $top === false ? null : [
				'id'       => (int)$top['id'],
				'nom'      => $top['nom'],
				'quantite' => (int)$top['quantite'],
			],
			'ca_par_jour'    => $caParJour,
			'stock_bas'      => $stockBas,
			'nb_stock_bas'   => $nbStockBas,
			'nb_attente'     => $nbAttente,
			'debut'          => $debut,
		];
	}
}
