<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use app\models\VenteException;
use Flight;

/**
 * API v1 des ventes. Format figé : des clients l'utilisent déjà.
 */
class VenteControllerV1
{
	private OrderModel $model;

	public function __construct()
	{
		$this->model = new OrderModel(Flight::db());
	}

	/** Toutes les ventes, la plus récente d'abord : la v1 n'a ni pagination ni filtre. */
	public function lister(): void
	{
		$ventes = $this->model->lister(1, PHP_INT_MAX, [])['ventes'];
		$liste = [];
		foreach ($ventes as $vente) {
			$liste[] = VentePresenterV1::presenter($vente);
		}
		Reponse::ok($liste);
	}

	public function lire(string $id): void
	{
		$vente = $this->trouverOu404((int)$id);
		if ($vente !== null) {
			$this->repondre($vente);
		}
	}

	public function creer(): void
	{
		$corps = $this->lireCorps();
		if ($corps === null) {
			return;
		}
		[$donnees, $erreurs] = $this->model->valider($corps);
		if ($erreurs !== []) {
			$this->erreurValidation($erreurs);
			return;
		}
		try {
			// null : pas de vendeur, comme une commande passée en ligne
			$id = $this->model->creer($donnees['customer_id'], null, $donnees['quantites'], $donnees['statut']);
		} catch (VenteException $e) {
			// Stock insuffisant, article inconnu ou retiré
			$this->erreurValidation(['lignes' => $e->getMessage()]);
			return;
		}
		Flight::response()->header('Location', '/api/v1/ventes/' . $id);
		$this->repondre($this->model->trouver($id), 201);
	}

	/** Seul le statut change : les lignes et les prix d'une vente sont figés. */
	public function modifier(string $id): void
	{
		if ($this->trouverOu404((int)$id) === null) {
			return;
		}
		$corps = $this->lireCorps();
		if ($corps === null) {
			return;
		}
		$statut = $corps['statut'] ?? '';
		if ($statut !== 'en_cours' && $statut !== 'payee' && $statut !== 'annulee') {
			$this->erreurValidation(['statut' => 'Statut attendu : en_cours, payee ou annulee.']);
			return;
		}
		try {
			$this->model->changerStatut((int)$id, $statut, null);
		} catch (VenteException $e) {
			$this->erreurValidation(['statut' => $e->getMessage()]);
			return;
		}
		if ($statut === 'annulee') {
			journaliser('vente_annulee', 'vente', (int)$id);
		}
		$this->repondre($this->model->trouver((int)$id));
	}

	/** Suppression logique ; les articles sont remis en stock. */
	public function supprimer(string $id): void
	{
		if ($this->trouverOu404((int)$id) === null) {
			return;
		}
		$this->model->supprimer((int)$id);
		journaliser('vente_supprimee', 'vente', (int)$id);
		Reponse::vide();
	}

	public function verbeInterdit(): void
	{
		Reponse::erreurV1('Verbe non autorisé', 405);
	}

	private function repondre(array $vente, int $code = 200): void
	{
		Reponse::ok(VentePresenterV1::presenter($vente), $code);
	}

	/** Corps JSON, ou null après avoir répondu 400. */
	private function lireCorps(): ?array
	{
		$corps = json_decode(Flight::request()->getBody(), true);
		if (!is_array($corps)) {
			Reponse::erreurV1('Corps JSON invalide', 400);
			return null;
		}
		return $corps;
	}

	/** Format v1 : un seul message, celui de la première erreur. */
	private function erreurValidation(array $champs): void
	{
		foreach ($champs as $champ => $message) {
			Reponse::erreurV1($champ . ' : ' . $message, 400);
			return;
		}
	}

	/** Vente, ou null après avoir répondu 404. */
	private function trouverOu404(int $id): ?array
	{
		$vente = $this->model->trouver($id);
		if ($vente === null) {
			Reponse::erreurV1('Vente introuvable', 404);
		}
		return $vente;
	}
}
