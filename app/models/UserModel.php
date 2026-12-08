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
		$stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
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
}
