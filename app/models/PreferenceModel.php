<?php

namespace app\models;

use PDO;

/**
 * Préférences d'un membre de l'équipe (A, partie 2, tâches A7 et A9) : langue et notifications.
 */
class PreferenceModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Préférences enregistrées, ou valeurs par défaut si l'utilisateur n'en a pas encore.
	 *
	 * @return array{langue:string, notifications:int}
	 */
	public function lire(int $userId): array
	{
		$stmt = $this->db->prepare('SELECT langue, notifications FROM user_preferences WHERE user_id = ?');
		$stmt->execute([$userId]);
		$ligne = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($ligne === false) {
			return ['langue' => 'fr', 'notifications' => 0];
		}
		return ['langue' => $ligne['langue'], 'notifications' => (int)$ligne['notifications']];
	}

	/** Crée ou remplace les préférences (une seule ligne par utilisateur). */
	public function enregistrer(int $userId, string $langue, bool $notifications): void
	{
		if (!isset(LANGUES[$langue])) {
			throw new \InvalidArgumentException('Langue inconnue.');
		}
		$this->db->prepare(
			"INSERT INTO user_preferences (user_id, langue, notifications) VALUES (?, ?, ?)
			 ON CONFLICT (user_id) DO UPDATE SET langue = excluded.langue,
			     notifications = excluded.notifications, updated_at = datetime('now','localtime')"
		)->execute([$userId, $langue, (int)$notifications]);
	}

	/**
	 * Réserve l'envoi des alertes du jour. Vrai une seule fois par jour et par utilisateur,
	 * et jamais si les notifications sont désactivées.
	 */
	public function reserverAlerteDuJour(int $userId): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE user_preferences SET derniere_alerte = date('now','localtime')
			 WHERE user_id = ? AND notifications = 1
			   AND (derniere_alerte IS NULL OR derniere_alerte < date('now','localtime'))"
		);
		$stmt->execute([$userId]);
		return $stmt->rowCount() === 1;
	}
}
