<?php

namespace app\models;

use PDO;

class CustomerModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Liste paginée des clients (suppression logique exclue).
	 * Tri sur toute la liste via ORDER BY, jamais sur la page seule.
	 */
	public function lister(int $page = 1, int $parPage = 10, string $recherche = '', string $tri = 'nom', string $ordre = 'ASC', string $activite = ''): array
	{
		$colonnesAutorisees = ['nom', 'prenom', 'telephone', 'email', 'created_at'];
		if (!in_array($tri, $colonnesAutorisees, true)) {
			$tri = 'nom';
		}
		$ordre = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';

		$where = 'deleted_at IS NULL';
		$params = [];
		if ($recherche !== '') {
			$where .= ' AND (nom LIKE ? OR prenom LIKE ? OR telephone LIKE ?)';
			$like = '%' . $recherche . '%';
			$params = [$like, $like, $like];
		}
		// Filtre « activité » : client ayant (ou non) acheté sur les 30 derniers jours.
		// Sous-requête EXISTS : la base filtre, on ne charge pas toutes les ventes en PHP.
		$achatRecent = "EXISTS (SELECT 1 FROM orders o WHERE o.customer_id = customers.id
			AND o.deleted_at IS NULL AND o.statut <> 'annulee'
			AND o.created_at >= datetime('now','localtime','-30 days'))";
		if ($activite === 'actifs') {
			$where .= ' AND ' . $achatRecent;
		} elseif ($activite === 'inactifs') {
			$where .= ' AND NOT ' . $achatRecent;
		}

		$stmt = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE $where");
		$stmt->execute($params);
		$total = (int)$stmt->fetchColumn();

		$offset = max(0, ($page - 1) * $parPage);
		$stmt = $this->db->prepare(
			"SELECT * FROM customers WHERE $where ORDER BY $tri $ordre, id ASC LIMIT ? OFFSET ?"
		);
		// Les ? du WHERE apparaissent avant LIMIT/OFFSET dans la requête : on les lie en premier
		$i = 1;
		foreach ($params as $p) {
			$stmt->bindValue($i++, $p);
		}
		$stmt->bindValue($i++, $parPage, PDO::PARAM_INT);
		$stmt->bindValue($i, $offset, PDO::PARAM_INT);
		$stmt->execute();

		return [
			'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC),
			'total'   => $total,
			'pages'   => max(1, (int)ceil($total / $parPage)),
			'page'    => $page,
		];
	}

	public function trouver(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL');
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	/**
	 * Ventes du client (une seule requête, pas de N+1).
	 */
	public function ventesDuClient(int $customerId): array
	{
		$stmt = $this->db->prepare(
			'SELECT o.*, u.nom AS vendeur
			 FROM orders o JOIN users u ON u.id = o.user_id
			 WHERE o.customer_id = ? AND o.deleted_at IS NULL
			 ORDER BY o.created_at DESC'
		);
		$stmt->execute([$customerId]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Validation serveur. Retourne [donnees, erreurs].
	 */
	public function valider(array $data, ?int $idExclu = null): array
	{
		$erreurs = [];
		$donnees = [
			'nom'       => trim((string)($data['nom'] ?? '')),
			'prenom'    => trim((string)($data['prenom'] ?? '')),
			'telephone' => trim((string)($data['telephone'] ?? '')),
			'email'     => trim((string)($data['email'] ?? '')),
			'adresse'   => trim((string)($data['adresse'] ?? '')),
		];

		if ($donnees['nom'] === '' || mb_strlen($donnees['nom']) > 100) {
			$erreurs['nom'] = 'Le nom est obligatoire (100 caractères max).';
		}
		if ($donnees['prenom'] === '' || mb_strlen($donnees['prenom']) > 100) {
			$erreurs['prenom'] = 'Le prénom est obligatoire (100 caractères max).';
		}
		if ($donnees['telephone'] === '' || !preg_match('/^[0-9+\s().-]{8,20}$/', $donnees['telephone'])) {
			$erreurs['telephone'] = 'Numéro de téléphone invalide (8 à 20 chiffres).';
		}
		if ($donnees['email'] !== '' && !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
			$erreurs['email'] = 'Adresse e-mail invalide.';
		}
		if (mb_strlen($donnees['adresse']) > 255) {
			$erreurs['adresse'] = 'Adresse trop longue (255 caractères max).';
		}

		// Unicité de l'e-mail (si fourni) parmi les clients non supprimés
		if ($donnees['email'] !== '' && $erreurs === []) {
			$stmt = $this->db->prepare('SELECT id FROM customers WHERE email = ? AND deleted_at IS NULL AND id != ?');
			$stmt->execute([$donnees['email'], $idExclu ?? 0]);
			if ($stmt->fetch() !== false) {
				$erreurs['email'] = 'Cet e-mail est déjà utilisé par un autre client.';
			}
		}

		return [$donnees, $erreurs];
	}

	public function creer(array $donnees): int
	{
		$stmt = $this->db->prepare(
			'INSERT INTO customers (nom, prenom, telephone, email, adresse) VALUES (?, ?, ?, ?, ?)'
		);
		$stmt->execute([
			$donnees['nom'], $donnees['prenom'], $donnees['telephone'],
			$donnees['email'] !== '' ? $donnees['email'] : null,
			$donnees['adresse'] !== '' ? $donnees['adresse'] : null,
		]);
		return (int)$this->db->lastInsertId();
	}

	public function modifier(int $id, array $donnees): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE customers SET nom = ?, prenom = ?, telephone = ?, email = ?, adresse = ?
			 WHERE id = ? AND deleted_at IS NULL'
		);
		return $stmt->execute([
			$donnees['nom'], $donnees['prenom'], $donnees['telephone'],
			$donnees['email'] !== '' ? $donnees['email'] : null,
			$donnees['adresse'] !== '' ? $donnees['adresse'] : null,
			$id,
		]);
	}

	/**
	 * Clients supprimés (corbeille), les plus récents d'abord.
	 */
	public function listerSupprimes(): array
	{
		return $this->db->query(
			'SELECT * FROM customers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function trouverSupprime(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	/**
	 * Restauration depuis la corbeille. Refusée si un client actif a pris le même e-mail entre-temps.
	 */
	public function restaurer(int $id): bool
	{
		$client = $this->trouverSupprime($id);
		if ($client === null) {
			return false;
		}
		if (!empty($client['email'])) {
			$stmt = $this->db->prepare('SELECT 1 FROM customers WHERE email = ? AND deleted_at IS NULL AND id != ?');
			$stmt->execute([$client['email'], $id]);
			if ($stmt->fetch() !== false) {
				return false;
			}
		}
		$stmt = $this->db->prepare('UPDATE customers SET deleted_at = NULL WHERE id = ?');
		return $stmt->execute([$id]);
	}

	/**
	 * Suppression logique : on ne touche jamais aux ventes liées.
	 */
	public function supprimer(int $id): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE customers SET deleted_at = datetime('now','localtime') WHERE id = ? AND deleted_at IS NULL"
		);
		return $stmt->execute([$id]);
	}

	/* ============================================================
	 * Méthodes pour l'authentification web des clients
	 * ============================================================ */

	/**
	 * Trouve un client par son email.
	 */
	public function trouverParEmail(string $email): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM customers WHERE email = ? AND deleted_at IS NULL');
		$stmt->execute([$email]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	/**
	 * Crée un client avec un mot de passe hashé.
	 */
	public function creerAvecMotDePasse(array $donnees, string $password): int
	{
		$passwordHash = password_hash($password, PASSWORD_DEFAULT);
		$stmt = $this->db->prepare(
			'INSERT INTO customers (nom, prenom, telephone, email, adresse, password_hash) VALUES (?, ?, ?, ?, ?, ?)'
		);
		$stmt->execute([
			$donnees['nom'], $donnees['prenom'], $donnees['telephone'],
			$donnees['email'] !== '' ? $donnees['email'] : null,
			$donnees['adresse'] !== '' ? $donnees['adresse'] : null,
			$passwordHash,
		]);
		return (int)$this->db->lastInsertId();
	}

	/**
	 * Vérifie les identifiants de connexion.
	 * Retourne le client si valide, null sinon.
	 */
	public function verifierMotDePasse(string $email, string $password): ?array
	{
		$client = $this->trouverParEmail($email);
		if ($client === null || !isset($client['password_hash'])) {
			return null;
		}
		if (password_verify($password, $client['password_hash'])) {
			return $client;
		}
		return null;
	}

	/**
	 * Met à jour le mot de passe d'un client.
	 */
	public function mettreAJourMotDePasse(int $id, string $password): bool
	{
		$passwordHash = password_hash($password, PASSWORD_DEFAULT);
		$stmt = $this->db->prepare(
			'UPDATE customers SET password_hash = ? WHERE id = ? AND deleted_at IS NULL'
		);
		return $stmt->execute([$passwordHash, $id]);
	}

	/**
	 * Récupère l'historique des commandes d'un client.
	 */
	public function historiqueCommandes(int $customerId): array
	{
		$stmt = $this->db->prepare(
			'SELECT o.*, COUNT(ol.id) AS nombre_articles
			 FROM orders o
			 LEFT JOIN order_lines ol ON ol.order_id = o.id
			 WHERE o.customer_id = ? AND o.deleted_at IS NULL
			 GROUP BY o.id
			 ORDER BY o.created_at DESC'
		);
		$stmt->execute([$customerId]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Récupère les détails d'une commande d'un client.
	 */
	public function detailsCommande(int $orderId, int $customerId): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT o.*, ol.quantite, ol.prix_unitaire, p.nom AS produit_nom, p.description AS produit_description
			 FROM orders o
			 JOIN order_lines ol ON ol.order_id = o.id
			 JOIN products p ON p.id = ol.product_id
			 WHERE o.id = ? AND o.customer_id = ? AND o.deleted_at IS NULL'
		);
		$stmt->execute([$orderId, $customerId]);
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		if (empty($rows)) {
			return null;
		}
		return [
			'commande' => [
				'id' => $rows[0]['id'],
				'created_at' => $rows[0]['created_at'],
				'statut' => $rows[0]['statut'],
				'total' => $rows[0]['total'],
			],
			'lignes' => $rows,
		];
	}
}
