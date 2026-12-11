<?php

namespace app\models;

use PDO;

/**
 * Profil de l'utilisateur connecté (B).
 * Le rôle n'est JAMAIS modifiable ici : aucune requête de ce modèle ne touche users.role.
 */
class ProfileModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function trouver(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT id, nom, email, role, password_hash, created_at FROM users WHERE id = ?');
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row === false ? null : $row;
	}

	/**
	 * Validation des informations (nom, e-mail). Seuls ces deux champs sont lus :
	 * un champ « role » ajouté à la main dans le formulaire est ignoré.
	 */
	public function validerInfos(array $data, int $idUser): array
	{
		$d = [
			'nom'   => trim((string)($data['nom'] ?? '')),
			'email' => strtolower(trim((string)($data['email'] ?? ''))),
		];
		$erreurs = [];
		if ($d['nom'] === '') {
			$erreurs['nom'] = 'Le nom est obligatoire.';
		} elseif (mb_strlen($d['nom']) > 100) {
			$erreurs['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
		}
		if ($d['email'] === '') {
			$erreurs['email'] = 'L\'e-mail est obligatoire : il sert à se connecter.';
		} elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
			$erreurs['email'] = 'Adresse e-mail invalide (exemple : prenom@patte.fr).';
		} else {
			$stmt = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) AND id != ?');
			$stmt->execute([$d['email'], $idUser]);
			if ($stmt->fetch() !== false) {
				$erreurs['email'] = 'Cet e-mail est déjà utilisé par un autre compte.';
			}
		}
		return [$d, $erreurs];
	}

	public function modifierInfos(int $id, array $d): void
	{
		$stmt = $this->db->prepare('UPDATE users SET nom = ?, email = ? WHERE id = ?');
		$stmt->execute([$d['nom'], $d['email'], $id]);
	}

	/** Nouvelle adresse demandée mais pas encore confirmée (lien toujours valable), ou null. */
	public function adresseEnAttente(int $id): ?string
	{
		$stmt = $this->db->prepare(
			"SELECT nouvelle_adresse FROM email_verifications
			 WHERE user_id = ? AND nouvelle_adresse IS NOT NULL AND used_at IS NULL
			   AND expires_at > datetime('now','localtime')
			 ORDER BY id DESC LIMIT 1"
		);
		$stmt->execute([$id]);
		$adresse = $stmt->fetchColumn();
		return $adresse === false ? null : (string)$adresse;
	}

	/**
	 * Changement de mot de passe : l'ancien est toujours exigé.
	 */
	public function validerMotDePasse(array $user, array $data): array
	{
		$ancien = (string)($data['ancien_mdp'] ?? '');
		$nouveau = (string)($data['nouveau_mdp'] ?? '');
		$confirmation = (string)($data['confirmation_mdp'] ?? '');
		$erreurs = [];

		if ($ancien === '' || !password_verify($ancien, $user['password_hash'])) {
			$erreurs['ancien_mdp'] = 'Mot de passe actuel incorrect.';
		}
		if (mb_strlen($nouveau) < 8) {
			$erreurs['nouveau_mdp'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
		} elseif (mb_strlen($nouveau) > 72) {
			$erreurs['nouveau_mdp'] = 'Le nouveau mot de passe ne doit pas dépasser 72 caractères.';
		} elseif ($ancien !== '' && $nouveau === $ancien) {
			$erreurs['nouveau_mdp'] = 'Le nouveau mot de passe doit être différent de l\'actuel.';
		}
		if (!isset($erreurs['nouveau_mdp']) && $confirmation !== $nouveau) {
			$erreurs['confirmation_mdp'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
		}
		return [$nouveau, $erreurs];
	}

	public function modifierMotDePasse(int $id, string $nouveau): void
	{
		$stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
		$stmt->execute([password_hash($nouveau, PASSWORD_DEFAULT), $id]);
	}
}
