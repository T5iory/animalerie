<?php

namespace app\models;

use PDO;

/**
 * Ventes (A, niveau 2).
 * - Une vente, ses lignes et la baisse du stock sont enregistrées dans UNE transaction :
 *   tout est écrit, ou rien.
 * - Le prix unitaire est figé dans la ligne au moment de la vente.
 * - Le total est toujours calculé ici, côté serveur, depuis les lignes.
 * - Le stock ne devient jamais négatif : la baisse est conditionnelle (stock >= quantité).
 */
class OrderModel
{
	/** Changements de statut autorisés. Une vente annulée ne revient pas. */
	public const TRANSITIONS = [
		'en_cours' => ['payee', 'annulee'],
		'payee'    => ['annulee'],
		'annulee'  => [],
	];

	/** Colonnes triables de la liste des ventes : liste blanche (jamais une colonne venue de l'URL). */
	public const COLONNES_TRI = [
		'date'   => 'o.created_at',
		'id'     => 'o.id',
		'client' => 'c.nom',
		'statut' => 'o.statut',
		'total'  => 'o.total',
		'vendeur' => 'u.nom',
	];

	/**
	 * Vente en retard : « en cours » depuis plus de 48 h (table orders d'alias « o »).
	 * 'localtime' est nécessaire : created_at est enregistré à l'heure locale.
	 */
	public const CONDITION_RETARD = "o.statut = 'en_cours' AND o.created_at < datetime('now','localtime','-48 hours')";

	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Enregistre une vente. Si une transaction est déjà ouverte (SubmissionTokenModel),
	 * la vente en fait partie ; sinon, elle ouvre la sienne.
	 *
	 * @param array<int,int> $quantites  id article => quantité (> 0)
	 * @param ?int           $userId     vendeur ; null pour une commande passée en ligne
	 * @throws VenteException refus métier, message lisible par l'utilisateur
	 */
	public function creer(int $customerId, ?int $userId, array $quantites, string $statut = 'en_cours'): int
	{
		$quantites = array_filter(array_map('intval', $quantites), fn(int $q) => $q > 0);
		if ($quantites === []) {
			throw new VenteException('La vente doit contenir au moins un article.');
		}
		if (!isset(self::TRANSITIONS[$statut]) || $statut === 'annulee') {
			throw new VenteException('Statut de vente invalide.');
		}

		$transactionIci = !$this->db->inTransaction();
		if ($transactionIci) {
			$this->db->beginTransaction();
		}
		try {
			$stmt = $this->db->prepare('SELECT 1 FROM customers WHERE id = ? AND deleted_at IS NULL');
			$stmt->execute([$customerId]);
			if ($stmt->fetchColumn() === false) {
				throw new VenteException('Ce client n\'existe pas ou a été supprimé.');
			}

			$lecture = $this->db->prepare(
				'SELECT id, nom, prix, stock, disponible FROM products WHERE id = ? AND deleted_at IS NULL'
			);
			$baisse = $this->db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
			$lignes = [];
			$total = 0;

			foreach ($quantites as $productId => $quantite) {
				$lecture->execute([(int)$productId]);
				$produit = $lecture->fetch(PDO::FETCH_ASSOC);
				if ($produit === false) {
					throw new VenteException('Un article de la vente n\'existe plus.');
				}
				if ((int)$produit['disponible'] !== 1) {
					throw new VenteException('« ' . $produit['nom'] . ' » est retiré de la vente.');
				}
				// Baisse conditionnelle : si deux ventes arrivent en même temps, une seule passe
				$baisse->execute([$quantite, (int)$productId, $quantite]);
				if ($baisse->rowCount() !== 1) {
					throw new VenteException(sprintf(
						'Stock insuffisant pour « %s » : %d demandé(s), %d disponible(s).',
						$produit['nom'], $quantite, (int)$produit['stock']
					));
				}
				$lignes[] = [(int)$productId, $quantite, (float)$produit['prix']];
				$total += $quantite * (float)$produit['prix'];
			}

			$stmt = $this->db->prepare(
				'INSERT INTO orders (customer_id, user_id, statut, total) VALUES (?, ?, ?, ?)'
			);
			$stmt->execute([$customerId, $userId, $statut, $total]);
			$orderId = (int)$this->db->lastInsertId();

			$insert = $this->db->prepare(
				'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)'
			);
			foreach ($lignes as [$productId, $quantite, $prix]) {
				$insert->execute([$orderId, $productId, $quantite, $prix]);
			}

			$this->ajouterHistorique($orderId, null, $statut, $userId);

			if ($transactionIci) {
				$this->db->commit();
			}
			return $orderId;
		} catch (\Throwable $e) {
			if ($transactionIci) {
				$this->db->rollBack();
			}
			throw $e;
		}
	}

	/**
	 * Liste paginée avec filtres (statut, période, client, retard). Tout est fait par la base.
	 *
	 * @param array{statut?:string,du?:string,au?:string,q?:string,retard?:string} $filtres  dates au format AAAA-MM-JJ
	 */
	public function lister(int $page, int $parPage, array $filtres, string $tri = 'date', string $ordre = 'DESC'): array
	{
		$colonne = self::COLONNES_TRI[$tri] ?? self::COLONNES_TRI['date'];
		$ordre = strtoupper($ordre) === 'ASC' ? 'ASC' : 'DESC';

		$where = 'o.deleted_at IS NULL';
		$params = [];
		if (isset(self::TRANSITIONS[$filtres['statut'] ?? ''])) {
			$where .= ' AND o.statut = ?';
			$params[] = $filtres['statut'];
		}
		if (!empty($filtres['retard'])) {
			$where .= ' AND ' . self::CONDITION_RETARD;
		}
		if (($filtres['du'] ?? '') !== '') {
			$where .= ' AND date(o.created_at) >= ?';
			$params[] = $filtres['du'];
		}
		if (($filtres['au'] ?? '') !== '') {
			$where .= ' AND date(o.created_at) <= ?';
			$params[] = $filtres['au'];
		}
		if (($filtres['q'] ?? '') !== '') {
			$where .= ' AND (c.nom LIKE ? OR c.prenom LIKE ? OR c.telephone LIKE ?)';
			$like = '%' . $filtres['q'] . '%';
			array_push($params, $like, $like, $like);
		}

		$from = 'FROM orders o JOIN customers c ON c.id = o.customer_id LEFT JOIN users u ON u.id = o.user_id';

		// Nombre et somme sur TOUTE la sélection (pas seulement la page affichée)
		$stmt = $this->db->prepare(
			"SELECT COUNT(*) AS nb, COALESCE(SUM(CASE WHEN o.statut = 'payee' THEN o.total END), 0) AS ca $from WHERE $where"
		);
		$stmt->execute($params);
		$stats = $stmt->fetch(PDO::FETCH_ASSOC);
		$total = (int)$stats['nb'];

		$pages = max(1, (int)ceil($total / $parPage));
		$page = min(max(1, $page), $pages);

		$stmt = $this->db->prepare(
			"SELECT o.id, o.statut, o.total, o.created_at, o.customer_id,
			        c.prenom || ' ' || c.nom AS client, u.nom AS vendeur
			 $from WHERE $where
			 ORDER BY $colonne $ordre, o.created_at DESC, o.id DESC
			 LIMIT ? OFFSET ?"
		);
		$i = 1;
		foreach ($params as $p) {
			$stmt->bindValue($i++, $p);
		}
		$stmt->bindValue($i++, $parPage, PDO::PARAM_INT);
		$stmt->bindValue($i, ($page - 1) * $parPage, PDO::PARAM_INT);
		$stmt->execute();

		return [
			'ventes'    => $stmt->fetchAll(PDO::FETCH_ASSOC),
			'total'     => $total,
			'ca_payees' => (float)$stats['ca'],
			'pages'     => $pages,
			'page'      => $page,
		];
	}

	/**
	 * Vente avec ses lignes : une seule requête jointe (pas de N+1).
	 * $customerId limite la recherche aux ventes d'un client (espace client du site).
	 */
	public function trouver(int $id, ?int $customerId = null): ?array
	{
		$sql = "SELECT o.id, o.statut, o.total, o.created_at, o.customer_id,
		               c.prenom || ' ' || c.nom AS client, c.telephone, u.nom AS vendeur,
		               l.product_id, l.quantite, l.prix_unitaire, p.nom AS produit
		        FROM orders o
		        JOIN customers c ON c.id = o.customer_id
		        LEFT JOIN users u ON u.id = o.user_id
		        LEFT JOIN order_lines l ON l.order_id = o.id
		        LEFT JOIN products p ON p.id = l.product_id
		        WHERE o.id = ? AND o.deleted_at IS NULL";
		$params = [$id];
		if ($customerId !== null) {
			$sql .= ' AND o.customer_id = ?';
			$params[] = $customerId;
		}
		$stmt = $this->db->prepare($sql . ' ORDER BY l.id');
		$stmt->execute($params);
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		if ($rows === []) {
			return null;
		}

		$vente = array_intersect_key($rows[0], array_flip(
			['id', 'statut', 'total', 'created_at', 'customer_id', 'client', 'telephone', 'vendeur']
		));
		$vente['lignes'] = [];
		foreach ($rows as $r) {
			if ($r['product_id'] !== null) {
				$vente['lignes'][] = [
					'product_id'    => (int)$r['product_id'],
					'produit'       => $r['produit'],
					'quantite'      => (int)$r['quantite'],
					'prix_unitaire' => (float)$r['prix_unitaire'],
				];
			}
		}
		return $vente;
	}

	/**
	 * Change le statut d'une vente. Une annulation remet les articles en stock,
	 * dans la même transaction que le changement de statut.
	 *
	 * @param ?int $userId  auteur du changement, écrit dans l'historique
	 * @throws VenteException transition interdite
	 */
	public function changerStatut(int $id, string $nouveau, ?int $userId): void
	{
		$this->db->beginTransaction();
		try {
			$stmt = $this->db->prepare('SELECT statut FROM orders WHERE id = ? AND deleted_at IS NULL');
			$stmt->execute([$id]);
			$actuel = $stmt->fetchColumn();
			if ($actuel === false) {
				throw new VenteException('Cette vente n\'existe pas.');
			}
			if (!in_array($nouveau, self::TRANSITIONS[$actuel] ?? [], true)) {
				throw new VenteException('Une vente « ' . (STATUTS_VENTE[$actuel] ?? $actuel)
					. ' » ne peut pas passer à « ' . (STATUTS_VENTE[$nouveau] ?? $nouveau) . ' ».');
			}

			if ($nouveau === 'annulee') {
				$this->remettreStock($id);
			}
			$this->db->prepare('UPDATE orders SET statut = ? WHERE id = ?')->execute([$nouveau, $id]);
			$this->ajouterHistorique($id, $actuel, $nouveau, $userId);

			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/** Remet en stock les articles d'une vente. Toujours appelée dans une transaction. */
	private function remettreStock(int $id): void
	{
		$this->db->prepare(
			'UPDATE products SET stock = stock + (
			     SELECT SUM(l.quantite) FROM order_lines l WHERE l.order_id = ? AND l.product_id = products.id)
			 WHERE id IN (SELECT product_id FROM order_lines WHERE order_id = ?)'
		)->execute([$id, $id]);
	}

	/**
	 * Suppression logique. Le stock est remis, sauf si la vente est déjà annulée
	 * (l'annulation l'a déjà remis).
	 */
	public function supprimer(int $id): bool
	{
		$this->db->beginTransaction();
		try {
			$vente = $this->trouver($id);
			if ($vente === null) {
				$this->db->rollBack();
				return false;
			}
			if ($vente['statut'] !== 'annulee') {
				$this->remettreStock($id);
			}
			$this->db->prepare("UPDATE orders SET deleted_at = datetime('now','localtime') WHERE id = ?")->execute([$id]);
			$this->db->commit();
			return true;
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Validation commune au formulaire web et à l'API. Retourne [donnees, erreurs].
	 * Reçoit customer_id, statut et lignes : [['product_id' => 1, 'quantite' => 2], ...]
	 */
	public function valider(array $data): array
	{
		$erreurs = [];
		$client = $data['customer_id'] ?? 0;
		$statut = $data['statut'] ?? '';
		$lignes = $data['lignes'] ?? [];

		if (is_array($client) || !$this->clientExiste((int)$client)) {
			$client = 0;
			$erreurs['customer_id'] = 'Choisissez un client existant.';
		}
		if ($statut !== 'en_cours' && $statut !== 'payee') {
			$erreurs['statut'] = 'Statut attendu : en_cours ou payee.';
		}

		// id article => quantité ; un article choisi deux fois est additionné
		$quantites = [];
		if (!is_array($lignes) || $lignes === []) {
			$lignes = [];
			$erreurs['lignes'] = 'Ajoutez au moins un article.';
		}
		foreach ($lignes as $ligne) {
			$article = $ligne['product_id'] ?? 0;
			$quantite = $ligne['quantite'] ?? 0;
			if (is_array($article) || (int)$article < 1) {
				$erreurs['lignes'] = 'Chaque ligne doit avoir un article.';
			} elseif (is_array($quantite) || !$this->quantiteValide((string)$quantite)) {
				$erreurs['lignes'] = 'Chaque quantité doit être un nombre entier supérieur à 0 (9999 au plus).';
			} else {
				$quantites[(int)$article] = ($quantites[(int)$article] ?? 0) + (int)$quantite;
			}
		}

		return [['customer_id' => (int)$client, 'statut' => $statut, 'quantites' => $quantites], $erreurs];
	}

	/** Entier de 1 à 9999. « 1.5 » ou « 2abc » changent quand on les convertit : refusés. */
	private function quantiteValide(string $quantite): bool
	{
		$nombre = (int)$quantite;
		return (string)$nombre === $quantite && $nombre >= 1 && $nombre <= 9999;
	}

	private function clientExiste(int $id): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM customers WHERE id = ? AND deleted_at IS NULL');
		$stmt->execute([$id]);
		return $stmt->fetchColumn() !== false;
	}

	/** Clients proposés dans le formulaire de vente. */
	public function clientsPourVente(): array
	{
		return $this->db->query(
			"SELECT id, prenom || ' ' || nom AS libelle, telephone FROM customers WHERE deleted_at IS NULL ORDER BY nom, prenom"
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	/** Articles proposés dans le formulaire : en vente et en stock. */
	public function articlesVendables(): array
	{
		return $this->db->query(
			'SELECT p.id, p.nom, p.prix, p.stock, c.nom AS categorie FROM products p
			 JOIN categories c ON c.id = p.category_id
			 WHERE p.deleted_at IS NULL AND p.disponible = 1 AND p.stock > 0
			 ORDER BY c.nom, p.nom'
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Une ligne par changement de statut. Toujours appelée dans la transaction du changement :
	 * un statut ne peut pas changer sans laisser de trace.
	 */
	private function ajouterHistorique(int $orderId, ?string $ancien, string $nouveau, ?int $userId): void
	{
		$this->db->prepare(
			'INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id) VALUES (?, ?, ?, ?)'
		)->execute([$orderId, $ancien, $nouveau, $userId]);
	}

	/**
	 * Changements de statut d'une vente, du plus ancien au plus récent (une requête jointe).
	 */
	public function historique(int $orderId): array
	{
		$stmt = $this->db->prepare(
			'SELECT h.ancien_statut, h.nouveau_statut, h.created_at, u.nom AS utilisateur
			 FROM order_status_history h LEFT JOIN users u ON u.id = h.user_id
			 WHERE h.order_id = ?
			 ORDER BY h.created_at, h.id'
		);
		$stmt->execute([$orderId]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Historique des commandes d'un client (espace client), avec le nombre d'articles.
	 */
	public function historiqueClient(int $customerId, int $page = 1): array
	{
		$stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ? AND deleted_at IS NULL');
		$stmt->execute([$customerId]);
		$bornes = bornesPage((int)$stmt->fetchColumn(), $page);
		$stmt = $this->db->prepare(
			'SELECT o.id, o.statut, o.total, o.created_at, COALESCE(SUM(l.quantite), 0) AS nombre_articles
			 FROM orders o
			 LEFT JOIN order_lines l ON l.order_id = o.id
			 WHERE o.customer_id = ? AND o.deleted_at IS NULL
			 GROUP BY o.id
			 ORDER BY o.created_at DESC, o.id DESC
			 LIMIT ? OFFSET ?'
		);
		$stmt->execute([$customerId, PAR_PAGE, $bornes['offset']]);
		return ['commandes' => $stmt->fetchAll(PDO::FETCH_ASSOC)] + $bornes;
	}
}
