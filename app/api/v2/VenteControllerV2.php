<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\OrderModel;
use app\models\VenteException;
use Flight;

/**
 * API v2 des ventes : enveloppe data/meta, pagination, filtre et erreurs détaillées.
 * Même modèle que la v1 et que le site.
 */
class VenteControllerV2
{
	private OrderModel $model;

	public function __construct()
	{
		$this->model = new OrderModel(Flight::db());
	}

	/** ?page=1&limite=10&statut=payee */
	public function lister(): void
	{
		$query = Flight::request()->query;

		// Pagination : page 1 au minimum, limite entre 1 et 100
		$page = (int)($query['page'] ?? 1);
		if ($page < 1) {
			$page = 1;
		}
		$limite = (int)($query['limite'] ?? 10);
		if ($limite < 1) {
			$limite = 1;
		}
		if ($limite > 100) {
			$limite = 100;
		}

		// Filtre facultatif
		$filtres = [];
		if (isset($query['statut'])) {
			$statut = $query['statut'];
			if ($statut !== 'en_cours' && $statut !== 'payee' && $statut !== 'annulee') {
				$this->erreurValidation(['statut' => 'Statut attendu : en_cours, payee ou annulee.']);
				return;
			}
			$filtres['statut'] = $statut;
		}

		$resultat = $this->model->lister($page, $limite, $filtres);

		// Après la dernière page, la liste est vide
		$liste = [];
		if ($page <= $resultat['pages']) {
			foreach ($resultat['ventes'] as $vente) {
				$liste[] = VentePresenterV2::presenter($vente);
			}
		}

		Reponse::ok([
			'data' => $liste,
			'meta' => ['page' => $page, 'limite' => $limite, 'total' => $resultat['total']],
		]);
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
		Flight::response()->header('Location', '/api/v2/ventes/' . $id);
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
		Reponse::erreurV2(405, 'VERBE_NON_AUTORISE', 'Verbe non autorisé');
	}

	private function repondre(array $vente, int $code = 200): void
	{
		Reponse::ok(['data' => VentePresenterV2::presenter($vente)], $code);
	}

	/** Corps JSON, ou null après avoir répondu 400. */
	private function lireCorps(): ?array
	{
		$corps = json_decode(Flight::request()->getBody(), true);
		if (!is_array($corps)) {
			Reponse::erreurV2(400, 'JSON_INVALIDE', 'Corps JSON invalide');
			return null;
		}
		return $corps;
	}

	/** @param array<string,string> $champs */
	private function erreurValidation(array $champs): void
	{
		Reponse::erreurV2(400, 'VALIDATION', 'Données invalides', $champs);
	}

	/** Vente, ou null après avoir répondu 404. */
	private function trouverOu404(int $id): ?array
	{
		$vente = $this->model->trouver($id);
		if ($vente === null) {
			Reponse::erreurV2(404, 'INTROUVABLE', 'Vente introuvable');
		}
		return $vente;
	}
}
