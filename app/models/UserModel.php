<?php

namespace app\models;

use PDO;

class UserModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Authentification : retourne l'utilisateur ou null.
	 * Le message d'erreur côté contrôleur est volontairement générique.
	 */
	public function trouverParEmail(string $email): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?)');
		$stmt->execute([$email]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	public function trouverParId(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT id, nom, email, role FROM users WHERE id = ?');
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	public function verifierMotDePasse(array $user, string $password): bool
	{
		return password_verify($password, $user['password_hash']);
	}

	/**
	 * Inscription (A) : l'e-mail est unique (contrainte UNIQUE + vérification ici).
	 */
	public function emailExiste(string $email): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?)');
		$stmt->execute([$email]);
		return $stmt->fetchColumn() !== false;
	}

	/**
	 * Crée un compte personnel. Le rôle est imposé (« vendeur ») :
	 * il ne vient jamais du formulaire.
	 */
	public function inscrire(string $nom, string $email, string $passwordHash): int
	{
		$stmt = $this->db->prepare(
			"INSERT INTO users (nom, email, password_hash, role) VALUES (?, ?, ?, 'vendeur')"
		);
		$stmt->execute([$nom, $email, $passwordHash]);
		return (int)$this->db->lastInsertId();
	}

	/* ============================================================
	 * Administration des comptes (A, niveau 2)
	 * ============================================================ */

	public function lister(int $page = 1): array
	{
		$bornes = bornesPage((int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn(), $page);
		$comptes = $this->db->query(
			'SELECT u.id, u.nom, u.email, u.role, u.created_at, COUNT(o.id) AS nb_ventes
			 FROM users u LEFT JOIN orders o ON o.user_id = u.id AND o.deleted_at IS NULL
			 GROUP BY u.id ORDER BY u.role, u.nom, u.id
			 LIMIT ' . PAR_PAGE . ' OFFSET ' . $bornes['offset']
		)->fetchAll(PDO::FETCH_ASSOC);
		return ['comptes' => $comptes] + $bornes;
	}

	/**
	 * Change le rôle d'un compte. Refusé s'il retirerait le dernier administrateur.
	 * Retourne un message d'erreur, ou null si le changement est fait.
	 */
	public function changerRole(int $id, string $role): ?string
	{
		if (!array_key_exists($role, ROLES)) {
			return 'Rôle inconnu.';
		}
		$compte = $this->trouverParId($id);
		if ($compte === null) {
			return 'Ce compte n\'existe pas.';
		}
		if ($compte['role'] === 'admin' && $role !== 'admin') {
			$nbAdmins = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
			if ($nbAdmins <= 1) {
				return 'Il doit toujours rester au moins un administrateur.';
			}
		}
		$stmt = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');
		$stmt->execute([$role, $id]);
		return null;
	}
}
