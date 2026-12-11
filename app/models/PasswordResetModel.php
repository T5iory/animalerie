<?php

namespace app\models;

use PDO;

/**
 * Réinitialisation du mot de passe (A, tâches A4 et A6).
 */
class PasswordResetModel extends JetonModel
{
	protected const TABLE = 'password_resets';

	/** Crée un jeton (les anciens ne marchent plus) et le retourne en clair, pour le lien. */
	public function creer(int $userId): string
	{
		[$clair, $hache] = genererJeton();
		$this->transaction(function () use ($userId, $hache) {
			$this->invalider($userId);
			$this->db->prepare(
				"INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, datetime('now','localtime', ?))"
			)->execute([$userId, $hache, '+' . VALIDITE_REINITIALISATION . ' seconds']);
		});
		return $clair;
	}

	/**
	 * Utilise le jeton et enregistre le nouveau mot de passe, dans la même transaction :
	 * jamais un jeton consommé sans changement, ni un changement qui laisse le jeton valable.
	 *
	 * @return ?int identifiant du compte, ou null si le jeton n'est plus valable
	 */
	public function reinitialiser(string $jeton, string $nouveauMotDePasse): ?int
	{
		return $this->transaction(function () use ($jeton, $nouveauMotDePasse): ?int {
			if (!$this->consommer($jeton)) {
				return null;
			}
			$stmt = $this->db->prepare('SELECT user_id FROM password_resets WHERE token_hash = ?');
			$stmt->execute([hacherJeton($jeton)]);
			$userId = (int)$stmt->fetchColumn();

			$this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
				->execute([password_hash($nouveauMotDePasse, PASSWORD_DEFAULT), $userId]);
			return $userId;
		});
	}
}
