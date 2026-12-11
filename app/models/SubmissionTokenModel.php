<?php

namespace app\models;

use PDO;

/**
 * Protection contre les doublons (A, partie 2, tâche A10).
 * Le jeton du formulaire est enregistré avec l'élément créé, dans la même transaction.
 * Si le même jeton revient (réponse perdue, « Réessayer », double clic), rien n'est créé :
 * on retrouve l'élément du premier envoi. C'est ce qu'on appelle une opération idempotente.
 */
class SubmissionTokenModel
{
	/** Un jeton plus vieux ne peut plus revenir : sa page et sa session sont fermées depuis longtemps. */
	private const CONSERVATION = '-7 days';

	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/** Élément déjà créé par cet utilisateur avec ce jeton, ou null. */
	public function resultat(string $jeton, int $userId, string $route): ?int
	{
		$stmt = $this->db->prepare('SELECT resultat_id FROM submission_tokens WHERE jeton = ? AND user_id = ? AND route = ?');
		$stmt->execute([$jeton, $userId, $route]);
		$id = $stmt->fetchColumn();
		return $id === false ? null : (int)$id;
	}

	/**
	 * Crée l'élément et enregistre le jeton : les deux, ou aucun. Si $creation échoue (stock
	 * insuffisant…), le jeton reste libre et le formulaire corrigé peut être renvoyé.
	 * En dernier recours, la clé primaire de la table refuse un jeton en double.
	 *
	 * @param callable():int $creation  retourne l'identifiant créé
	 */
	public function creerUneFois(string $jeton, int $userId, string $route, callable $creation): int
	{
		$this->db->beginTransaction();
		try {
			$id = $creation();
			$this->db->prepare('INSERT INTO submission_tokens (jeton, user_id, route, resultat_id) VALUES (?, ?, ?, ?)')
				->execute([$jeton, $userId, $route, $id]);
			$this->db->prepare("DELETE FROM submission_tokens WHERE created_at < datetime('now','localtime', ?)")
				->execute([self::CONSERVATION]);
			$this->db->commit();
			return $id;
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}
}
