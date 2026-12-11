<?php

namespace app\models;

use PDO;

/**
 * Vérification de l'adresse e-mail (A, tâches A7 et A9).
 * nouvelle_adresse vide : on vérifie l'adresse actuelle du compte.
 * nouvelle_adresse remplie : changement d'adresse, appliqué seulement à la confirmation.
 */
class EmailVerificationModel extends JetonModel
{
	protected const TABLE = 'email_verifications';

	/** Crée un jeton (les anciens ne marchent plus) et le retourne en clair, pour le lien. */
	public function creer(int $userId, ?string $nouvelleAdresse = null): string
	{
		[$clair, $hache] = genererJeton();
		$this->transaction(function () use ($userId, $nouvelleAdresse, $hache) {
			$this->invalider($userId);
			$this->db->prepare(
				"INSERT INTO email_verifications (user_id, nouvelle_adresse, token_hash, expires_at)
				 VALUES (?, ?, ?, datetime('now','localtime', ?))"
			)->execute([$userId, $nouvelleAdresse, $hache, '+' . VALIDITE_VERIFICATION . ' seconds']);
		});
		return $clair;
	}

	/**
	 * Confirme une adresse avec le jeton du lien.
	 *
	 * @return array{etat:string, user_id?:int, changement?:bool}
	 *         etat : 'ok', 'expire', 'utilise', 'inconnu', ou 'prise' si un autre compte
	 *         a pris la nouvelle adresse entre la demande et le clic
	 */
	public function confirmer(string $jeton): array
	{
		return $this->transaction(function () use ($jeton): array {
			$etat = $this->etat($jeton);
			if ($etat !== 'valide' || !$this->consommer($jeton)) {
				return ['etat' => $etat === 'valide' ? 'utilise' : $etat];
			}
			$stmt = $this->db->prepare('SELECT user_id, nouvelle_adresse FROM email_verifications WHERE token_hash = ?');
			$stmt->execute([hacherJeton($jeton)]);
			$demande = $stmt->fetch(PDO::FETCH_ASSOC);
			$userId = (int)$demande['user_id'];
			$adresse = $demande['nouvelle_adresse'];

			if ($adresse !== null) {
				// L'adresse était libre au moment de la demande : on revérifie au moment de remplacer
				$stmt = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) AND id != ?');
				$stmt->execute([$adresse, $userId]);
				if ($stmt->fetchColumn() !== false) {
					return ['etat' => 'prise'];
				}
				$this->db->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$adresse, $userId]);
			}
			$this->db->prepare("UPDATE users SET email_verified_at = datetime('now','localtime') WHERE id = ?")->execute([$userId]);
			return ['etat' => 'ok', 'user_id' => $userId, 'changement' => $adresse !== null];
		});
	}
}
