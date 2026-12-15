<?php

namespace app\models;

use PDO;

/**
 * Articles de l'animalerie (nourriture, accessoires, soins, animaux).
 * Pagination, tri, recherche et filtres sont faits par la base (LIMIT/OFFSET,
 * ORDER BY sur liste blanche, WHERE) : on ne charge jamais tout le catalogue.
 */
class ProductModel
{
	/** Seuil proposé pour un nouvel article. */
	public const SEUIL_PAR_DEFAUT = 5;

	/**
	 * « Stock bas » (table products d'alias « p »). Écrit une seule fois : la liste filtrée,
	 * les catégories et l'alerte du tableau de bord comptent ainsi la même chose.
	 */
	public const CONDITION_STOCK_BAS = 'p.stock <= p.seuil_alerte';

	/** Colonnes triables : liste blanche (on n'injecte jamais une colonne venue de l'URL). */
	public const COLONNES_TRI = [
		'nom'       => 'p.nom',
		'categorie' => 'c.nom',
		'prix'      => 'p.prix',
		'stock'     => 'p.stock',
	];

	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * @param array{q?:string,categorie?:int,stock_bas?:bool,en_vente?:bool,disponible?:int} $filtres
	 */
	public function lister(int $page, int $parPage, array $filtres, string $tri = 'nom', string $ordre = 'ASC'): array
	{
		$colonne = self::COLONNES_TRI[$tri] ?? self::COLONNES_TRI['nom'];
		$ordre = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';

		[$where, $params] = $this->construireFiltres($filtres);

		$stmt = $this->db->prepare("SELECT COUNT(*) FROM products p WHERE $where");
		$stmt->execute($params);
		$total = (int)$stmt->fetchColumn();

		$pages = max(1, (int)ceil($total / $parPage));
		$page = min(max(1, $page), $pages);
		$offset = ($page - 1) * $parPage;

		// Une seule requête avec jointure : le nom de la catégorie vient avec l'article (pas de N+1)
		$stmt = $this->db->prepare(
			"SELECT p.*, c.nom AS categorie
			 FROM products p JOIN categories c ON c.id = p.category_id
			 WHERE $where
			 ORDER BY $colonne $ordre, p.id ASC
			 LIMIT ? OFFSET ?"
		);
		$i = 1;
		foreach ($params as $p) {
			$stmt->bindValue($i++, $p);
		}
		$stmt->bindValue($i++, $parPage, PDO::PARAM_INT);
		$stmt->bindValue($i, $offset, PDO::PARAM_INT);
		$stmt->execute();

		return [
			'articles' => $stmt->fetchAll(PDO::FETCH_ASSOC),
			'total'    => $total,
			'pages'    => $pages,
			'page'     => $page,
		];
	}

	private function construireFiltres(array $filtres): array
	{
		$where = 'p.deleted_at IS NULL';
		$params = [];
		if (($filtres['q'] ?? '') !== '') {
			$where .= ' AND (p.nom LIKE ? OR p.description LIKE ?)';
			$like = '%' . $filtres['q'] . '%';
			array_push($params, $like, $like);
		}
		if (!empty($filtres['categorie'])) {
			$where .= ' AND p.category_id = ?';
			$params[] = (int)$filtres['categorie'];
		}
		// Catalogue public : on masque les articles retirés de la vente
		if (!empty($filtres['en_vente'])) {
			$where .= ' AND p.disponible = 1';
		}
		// API v2 : 1 = en vente, 0 = retirés de la vente
		if (isset($filtres['disponible'])) {
			$where .= ' AND p.disponible = ?';
			$params[] = (int)$filtres['disponible'];
		}
		if (!empty($filtres['stock_bas'])) {
			$where .= ' AND ' . self::CONDITION_STOCK_BAS;
		}
		return [$where, $params];
	}

	public function trouver(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT p.*, c.nom AS categorie FROM products p JOIN categories c ON c.id = p.category_id
			 WHERE p.id = ? AND p.deleted_at IS NULL'
		);
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	/**
	 * Articles en vente parmi les id donnés (panier). Un id supprimé, retiré ou inconnu est ignoré.
	 *
	 * @param int[] $ids
	 */
	public function trouverVendables(array $ids): array
	{
		if ($ids === []) {
			return [];
		}
		$stmt = $this->db->prepare(
			'SELECT p.*, c.nom AS categorie FROM products p JOIN categories c ON c.id = p.category_id
			 WHERE p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
			   AND p.deleted_at IS NULL AND p.disponible = 1'
		);
		$stmt->execute(array_values($ids));
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	public function trouverSupprime(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	/**
	 * Dernières ventes de l'article (une requête jointe).
	 */
	public function dernieresVentes(int $productId, int $page = 1): array
	{
		$bornes = bornesPage($this->nombreVentes($productId), $page);
		$stmt = $this->db->prepare(
			"SELECT o.id, o.created_at, o.statut, l.quantite, l.prix_unitaire,
			        cu.prenom || ' ' || cu.nom AS client
			 FROM order_lines l
			 JOIN orders o ON o.id = l.order_id
			 JOIN customers cu ON cu.id = o.customer_id
			 WHERE l.product_id = ? AND o.deleted_at IS NULL
			 ORDER BY o.created_at DESC, o.id DESC
			 LIMIT ? OFFSET ?"
		);
		$stmt->bindValue(1, $productId, PDO::PARAM_INT);
		$stmt->bindValue(2, PAR_PAGE, PDO::PARAM_INT);
		$stmt->bindValue(3, $bornes['offset'], PDO::PARAM_INT);
		$stmt->execute();
		return ['ventes' => $stmt->fetchAll(PDO::FETCH_ASSOC)] + $bornes;
	}

	public function nombreVentes(int $productId): int
	{
		// Même périmètre que dernieresVentes() : les ventes supprimées ne comptent pas
		$stmt = $this->db->prepare(
			'SELECT COUNT(*) FROM order_lines l JOIN orders o ON o.id = l.order_id WHERE l.product_id = ? AND o.deleted_at IS NULL'
		);
		$stmt->execute([$productId]);
		return (int)$stmt->fetchColumn();
	}

	/**
	 * Validation côté serveur, commune au formulaire web et à l'API. Retourne [donnees, erreurs] ; un message précis par champ.
	 */
	public function valider(array $data, array $categoriesIds): array
	{
		// Un tableau ou un objet à la place d'un texte : refusé champ par champ
		$malFormes = [];
		foreach (['nom', 'description', 'prix', 'stock', 'seuil_alerte', 'category_id', 'disponible'] as $champ) {
			if (is_array($data[$champ] ?? null)) {
				$malFormes[$champ] = 'Une valeur simple est attendue, pas une liste ni un objet.';
				unset($data[$champ]);
			}
		}

		$erreurs = [];
		$prixSaisi  = str_replace([' ', "\u{202F}", "\u{00A0}"], '', trim((string)($data['prix'] ?? '')));
		$stockSaisi = trim((string)($data['stock'] ?? ''));

		$donnees = [
			'nom'         => trim((string)($data['nom'] ?? '')),
			'description' => trim((string)($data['description'] ?? '')),
			'prix'        => $prixSaisi,
			'stock'       => $stockSaisi,
			'seuil_alerte' => trim((string)($data['seuil_alerte'] ?? '')),
			'category_id' => (string)($data['category_id'] ?? ''),
			'disponible'  => isset($data['disponible']) && (string)$data['disponible'] === '1' ? 1 : 0,
		];

		if ($donnees['nom'] === '') {
			$erreurs['nom'] = 'Le nom de l\'article est obligatoire.';
		} elseif (mb_strlen($donnees['nom']) > 150) {
			$erreurs['nom'] = 'Le nom ne doit pas dépasser 150 caractères (actuellement ' . mb_strlen($donnees['nom']) . ').';
		}
		if (mb_strlen($donnees['description']) > 1000) {
			$erreurs['description'] = 'La description ne doit pas dépasser 1000 caractères.';
		}
		if ($prixSaisi === '') {
			$erreurs['prix'] = 'Le prix est obligatoire (en ariary, ex. 25000).';
		} elseif (!preg_match('/^\d{1,9}$/', $prixSaisi)) {
			$erreurs['prix'] = 'Le prix doit être un nombre entier d\'ariary, sans virgule ni signe moins (ex. 25000).';
		}
		if ($stockSaisi === '') {
			$erreurs['stock'] = 'Le stock est obligatoire (0 si l\'article est épuisé).';
		} elseif (!preg_match('/^\d{1,6}$/', $stockSaisi)) {
			$erreurs['stock'] = 'Le stock doit être un nombre entier positif ou nul (ex. 12).';
		}
		if (!in_array((int)$donnees['category_id'], $categoriesIds, true)) {
			$erreurs['category_id'] = 'Choisissez une catégorie dans la liste.';
		}
		if (!preg_match('/^\d{1,6}$/', $donnees['seuil_alerte'])) {
			$erreurs['seuil_alerte'] = 'Le seuil d\'alerte doit être un nombre entier positif ou nul (ex. 5).';
		}

		// $malFormes d'abord : son message remplace « obligatoire »
		return [$donnees, $malFormes + $erreurs];
	}

	public function creer(array $d): int
	{
		$stmt = $this->db->prepare(
			'INSERT INTO products (nom, description, prix, stock, seuil_alerte, disponible, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)'
		);
		$stmt->execute([
			$d['nom'], $d['description'] !== '' ? $d['description'] : null,
			(int)$d['prix'], (int)$d['stock'], (int)$d['seuil_alerte'], (int)$d['disponible'], (int)$d['category_id'],
		]);
		return (int)$this->db->lastInsertId();
	}

	public function modifier(int $id, array $d): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE products SET nom = ?, description = ?, prix = ?, stock = ?, seuil_alerte = ?, disponible = ?, category_id = ?
			 WHERE id = ? AND deleted_at IS NULL'
		);
		return $stmt->execute([
			$d['nom'], $d['description'] !== '' ? $d['description'] : null,
			(int)$d['prix'], (int)$d['stock'], (int)$d['seuil_alerte'], (int)$d['disponible'], (int)$d['category_id'], $id,
		]);
	}

	/**
	 * Suppression logique : les lignes de vente qui citent l'article restent valides.
	 */
	public function supprimer(int $id): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE products SET deleted_at = datetime('now','localtime') WHERE id = ? AND deleted_at IS NULL"
		);
		return $stmt->execute([$id]);
	}

	public function listerSupprimes(int $page = 1): array
	{
		$bornes = bornesPage((int)$this->db->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL')->fetchColumn(), $page);
		$elements = $this->db->query(
			'SELECT p.*, c.nom AS categorie FROM products p JOIN categories c ON c.id = p.category_id
			 WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC, p.id DESC
			 LIMIT ' . PAR_PAGE . ' OFFSET ' . $bornes['offset']
		)->fetchAll(PDO::FETCH_ASSOC);
		return ['elements' => $elements] + $bornes;
	}

	public function restaurer(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE products SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1;
	}

	/**
	 * Suppression définitive d'un article déjà dans la corbeille (administrateur).
	 * Règle des données liées : BLOCAGE si l'article figure dans au moins une ligne de vente
	 * (la ligne garde la clé produit pour afficher le nom de l'article vendu).
	 *
	 * @return string 'ok' | 'lie' | 'absent'
	 */
	public function supprimerDefinitivement(int $id): string
	{
		// Contrôle et suppression dans la même transaction
		$this->db->beginTransaction();
		try {
			if ($this->trouverSupprime($id) === null) {
				$resultat = 'absent';
			} elseif ($this->nombreLignesTotal($id) > 0) {
				$resultat = 'lie';
			} else {
				$this->db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
				$resultat = 'ok';
			}
			$this->db->commit();
			return $resultat;
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/** Nombre de lignes de vente qui citent l'article (ventes annulées comprises). */
	public function nombreLignesTotal(int $id): int
	{
		$stmt = $this->db->prepare('SELECT COUNT(*) FROM order_lines WHERE product_id = ?');
		$stmt->execute([$id]);
		return (int)$stmt->fetchColumn();
	}
}
