<?php

namespace app\models;

use PDO;

/**
 * Jetons envoyés par e-mail (A, niveau 3) : partie commune à la réinitialisation du mot
 * de passe et à la vérification d'adresse.
 * - Le jeton en clair n'existe que dans le lien ; la base ne garde que son haché SHA-256.
 *   (Pas besoin de password_hash() : le jeton a 256 bits de hasard, il ne se devine pas.)
 * - Un jeton expire et ne sert qu'une fois (used_at). En créer un nouveau annule les anciens.
 */
abstract class JetonModel
{
	/** Nom de la table : constante écrite dans le code, jamais une valeur reçue. */
	protected const TABLE = '';

	protected PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/** État d'un jeton reçu en clair : 'valide', 'expire', 'utilise' ou 'inconnu'. */
	public function etat(string $jeton): string
	{
		$stmt = $this->db->prepare(
			"SELECT used_at IS NOT NULL AS utilise, expires_at <= datetime('now','localtime') AS expire
			 FROM " . static::TABLE . ' WHERE token_hash = ?'
		);
		$stmt->execute([hacherJeton($jeton)]);
		$ligne = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($ligne === false) {
			return 'inconnu';
		}
		return (int)$ligne['utilise'] === 1 ? 'utilise' : ((int)$ligne['expire'] === 1 ? 'expire' : 'valide');
	}

	/** Nombre de jetons créés pour ce compte depuis une heure (limite d'envois). */
	public function demandesRecentes(int $userId): int
	{
		$stmt = $this->db->prepare(
			'SELECT COUNT(*) FROM ' . static::TABLE . " WHERE user_id = ? AND created_at > datetime('now','localtime','-1 hour')"
		);
		$stmt->execute([$userId]);
		return (int)$stmt->fetchColumn();
	}

	/** Annule tous les jetons encore utilisables du compte. */
	protected function invalider(int $userId): void
	{
		$this->db->prepare(
			'UPDATE ' . static::TABLE . " SET used_at = datetime('now','localtime') WHERE user_id = ? AND used_at IS NULL"
		)->execute([$userId]);
	}

	/**
	 * Marque le jeton utilisé s'il est encore valable. Contrôle et marquage en UNE requête :
	 * deux clics simultanés ne peuvent pas passer tous les deux.
	 */
	protected function consommer(string $jeton): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE ' . static::TABLE . " SET used_at = datetime('now','localtime')
			 WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now','localtime')"
		);
		$stmt->execute([hacherJeton($jeton)]);
		return $stmt->rowCount() === 1;
	}

	/** Exécute $action dans une transaction : tout est enregistré, ou rien. */
	protected function transaction(callable $action): mixed
	{
		$this->db->beginTransaction();
		try {
			$resultat = $action();
			$this->db->commit();
			return $resultat;
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}
}
