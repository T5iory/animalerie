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

		// Page hors limites (ex. ?page=99) : on affiche la dernière page (A)
		$pages = max(1, (int)ceil($total / $parPage));
		$page  = min(max(1, $page), $pages);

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
			'pages'   => $pages,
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
	 * Ventes du client avec leurs lignes (A) : UNE seule requête jointe,
	 * pas de N+1. Les lignes sont ensuite regroupées par vente en PHP.
	 */
	public function ventesDuClient(int $customerId, int $page = 1): array
	{
		$bornes = bornesPage($this->nombreVentes($customerId), $page);
		$stmt = $this->db->prepare(
			'SELECT o.id, o.statut, o.total, o.created_at, u.nom AS vendeur,
			        p.nom AS produit, l.quantite, l.prix_unitaire
			 FROM orders o
			 LEFT JOIN users u ON u.id = o.user_id
			 LEFT JOIN order_lines l ON l.order_id = o.id
			 LEFT JOIN products p ON p.id = l.product_id
			 WHERE o.id IN (
			     SELECT id FROM orders WHERE customer_id = ? AND deleted_at IS NULL
			     ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?)
			 ORDER BY o.created_at DESC, o.id DESC, l.id ASC'
		);
		$stmt->execute([$customerId, PAR_PAGE, $bornes['offset']]);

		$ventes = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
			$id = (int)$row['id'];
			if (!isset($ventes[$id])) {
				$ventes[$id] = [
					'id'         => $id,
					'statut'     => $row['statut'],
					'total'      => $row['total'],
					'created_at' => $row['created_at'],
					'vendeur'    => $row['vendeur'],
					'lignes'     => [],
				];
			}
			if ($row['produit'] !== null) {
				$ventes[$id]['lignes'][] = [
					'produit'       => $row['produit'],
					'quantite'      => (int)$row['quantite'],
					'prix_unitaire' => $row['prix_unitaire'],
				];
			}
		}
		return ['ventes' => array_values($ventes)] + $bornes;
	}

	public function nombreVentes(int $customerId): int
	{
		$stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ? AND deleted_at IS NULL');
		$stmt->execute([$customerId]);
		return (int)$stmt->fetchColumn();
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
		// Caractères autorisés : chiffres, espaces, + ( ) . - ; et il faut 8 à 15 CHIFFRES réels
		// (sinon « -------- » passait la règle de longueur sans contenir un seul chiffre).
		$nbChiffres = preg_match_all('/\d/', $donnees['telephone']);
		if ($donnees['telephone'] === '') {
			$erreurs['telephone'] = 'Le téléphone est obligatoire (ex. 034 12 345 67).';
		} elseif (!preg_match('/^[0-9+\s().-]{8,20}$/', $donnees['telephone']) || $nbChiffres < 8 || $nbChiffres > 15) {
			$erreurs['telephone'] = 'Numéro de téléphone invalide : 8 à 15 chiffres, espaces et + ( ) . - acceptés (ex. 034 12 345 67).';
		}
		if (mb_strlen($donnees['email']) > 255) {
			$erreurs['email'] = 'Adresse e-mail trop longue (255 caractères max).';
		} elseif ($donnees['email'] !== '' && !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
			$erreurs['email'] = 'Adresse e-mail invalide (exemple : prenom.nom@mail.mg).';
		}
		if (mb_strlen($donnees['adresse']) > 255) {
			$erreurs['adresse'] = 'Adresse trop longue (255 caractères max).';
		}

		// Unicité de l'e-mail (si fourni) parmi les clients non supprimés
		if ($donnees['email'] !== '' && $erreurs === []) {
			$stmt = $this->db->prepare('SELECT id FROM customers WHERE LOWER(email) = LOWER(?) AND deleted_at IS NULL AND id != ?');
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
	public function listerSupprimes(int $page = 1): array
	{
		$bornes = bornesPage((int)$this->db->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NOT NULL')->fetchColumn(), $page);
		$elements = $this->db->query(
			'SELECT * FROM customers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC
			 LIMIT ' . PAR_PAGE . ' OFFSET ' . $bornes['offset']
		)->fetchAll(PDO::FETCH_ASSOC);
		return ['elements' => $elements] + $bornes;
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
		// Contrôle de l'e-mail et restauration en une seule requête : rien ne peut s'intercaler
		$stmt = $this->db->prepare(
			'UPDATE customers SET deleted_at = NULL
			 WHERE id = ? AND deleted_at IS NOT NULL
			   AND NOT EXISTS (
			       SELECT 1 FROM customers autre
			       WHERE autre.deleted_at IS NULL AND LOWER(autre.email) = LOWER(customers.email)
			   )'
		);
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1;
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
		$stmt = $this->db->prepare('SELECT * FROM customers WHERE LOWER(email) = LOWER(?) AND deleted_at IS NULL');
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
		if ($client === null || empty($client['password_hash'])) {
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
	 * Suppression définitive d'un client déjà dans la corbeille (administrateur).
	 * Règle des données liées : BLOCAGE. Un client qui a des ventes n'est jamais effacé,
	 * sinon l'historique des ventes et le chiffre d'affaires perdraient leur client.
	 *
	 * @return string 'ok' | 'lie' (ventes rattachées) | 'absent' (pas dans la corbeille)
	 */
	public function supprimerDefinitivement(int $id): string
	{
		// Contrôle et suppression dans la même transaction
		$this->db->beginTransaction();
		try {
			if ($this->trouverSupprime($id) === null) {
				$resultat = 'absent';
			} elseif ($this->nombreVentesTotal($id) > 0) {
				$resultat = 'lie';
			} else {
				$this->db->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
				$resultat = 'ok';
			}
			$this->db->commit();
			return $resultat;
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/** Nombre de ventes d'un client, y compris s'il est dans la corbeille. */
	public function nombreVentesTotal(int $id): int
	{
		$stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ?');
		$stmt->execute([$id]);
		return (int)$stmt->fetchColumn();
	}
}
