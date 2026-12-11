<?php

namespace app\models;

use PDO;

/**
 * Catégories d'articles (Nourriture, Accessoires, Soins, Animaux).
 * Pas de suppression logique ici : une catégorie n'est supprimable que si
 * aucun article (même dans la corbeille) ne la référence → jamais d'orphelin.
 */
class CategoryModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Catégories avec le nombre d'articles actifs (une seule requête groupée).
	 */
	public function listerAvecCompte(int $page = 1): array
	{
		$bornes = bornesPage((int)$this->db->query('SELECT COUNT(*) FROM categories')->fetchColumn(), $page);
		$stmt = $this->db->prepare(
			'SELECT c.id, c.nom,
			        COUNT(p.id) AS nb_articles,
			        COALESCE(SUM(CASE WHEN ' . ProductModel::conditionStockBas($this->db) . ' THEN 1 ELSE 0 END), 0) AS nb_stock_bas
			 FROM categories c
			 LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
			 GROUP BY c.id, c.nom
			 ORDER BY c.nom
			 LIMIT ' . PAR_PAGE . ' OFFSET ' . $bornes['offset']
		);
		$stmt->execute();
		return ['categories' => $stmt->fetchAll(PDO::FETCH_ASSOC)] + $bornes;
	}

	public function listerSimple(): array
	{
		return $this->db->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
	}

	public function ids(): array
	{
		return array_map('intval', $this->db->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN));
	}

	public function trouver(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM categories WHERE id = ?');
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	public function valider(array $data, ?int $idExclu = null): array
	{
		$nom = trim((string)($data['nom'] ?? ''));
		$erreurs = [];
		if ($nom === '') {
			$erreurs['nom'] = 'Le nom de la catégorie est obligatoire.';
		} elseif (mb_strlen($nom) > 60) {
			$erreurs['nom'] = 'Le nom ne doit pas dépasser 60 caractères.';
		} else {
			$stmt = $this->db->prepare('SELECT 1 FROM categories WHERE LOWER(nom) = LOWER(?) AND id != ?');
			$stmt->execute([$nom, $idExclu ?? 0]);
			if ($stmt->fetch() !== false) {
				$erreurs['nom'] = 'La catégorie « ' . $nom . ' » existe déjà.';
			}
		}
		return [['nom' => $nom], $erreurs];
	}

	public function creer(array $d): int
	{
		$stmt = $this->db->prepare('INSERT INTO categories (nom) VALUES (?)');
		$stmt->execute([$d['nom']]);
		return (int)$this->db->lastInsertId();
	}

	public function modifier(int $id, array $d): bool
	{
		$stmt = $this->db->prepare('UPDATE categories SET nom = ? WHERE id = ?');
		return $stmt->execute([$d['nom'], $id]);
	}

	/**
	 * Nombre d'articles (actifs ou dans la corbeille) rattachés à la catégorie.
	 */
	public function nombreArticlesLies(int $id): int
	{
		$stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
		$stmt->execute([$id]);
		return (int)$stmt->fetchColumn();
	}

	public function supprimer(int $id): bool
	{
		if ($this->nombreArticlesLies($id) > 0) {
			return false;
		}
		$stmt = $this->db->prepare('DELETE FROM categories WHERE id = ?');
		return $stmt->execute([$id]);
	}
}
