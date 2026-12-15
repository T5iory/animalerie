<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\CategoryModel;
use app\models\ProductModel;
use Flight;

/**
 * API v2 des articles : enveloppe data/meta, pagination, filtre et erreurs détaillées.
 * Même modèle que la v1 et que le site.
 */
class ArticleControllerV2
{
	private ProductModel $model;

	public function __construct()
	{
		$this->model = new ProductModel(Flight::db());
	}

	/** ?page=1&limite=10&disponible=1 */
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

		// Filtre facultatif : 1 = en vente, 0 = retiré de la vente
		$filtres = [];
		if (isset($query['disponible'])) {
			if ($query['disponible'] !== '0' && $query['disponible'] !== '1') {
				$this->erreurValidation(['disponible' => 'Valeurs acceptées : 0 ou 1.']);
				return;
			}
			$filtres['disponible'] = (int)$query['disponible'];
		}

		$resultat = $this->model->lister($page, $limite, $filtres);

		// Après la dernière page, la liste est vide
		$liste = [];
		if ($page <= $resultat['pages']) {
			foreach ($resultat['articles'] as $article) {
				$liste[] = ArticlePresenterV2::presenter($article);
			}
		}

		Reponse::ok([
			'data' => $liste,
			'meta' => ['page' => $page, 'limite' => $limite, 'total' => $resultat['total']],
		]);
	}

	public function lire(string $id): void
	{
		$article = $this->trouverOu404((int)$id);
		if ($article !== null) {
			$this->repondre($article);
		}
	}

	public function creer(): void
	{
		$donnees = $this->lireDonnees();
		if ($donnees === null) {
			return;
		}
		$id = $this->model->creer($donnees);
		Flight::response()->header('Location', '/api/v2/articles/' . $id);
		$this->repondre($this->model->trouver($id), 201);
	}

	/** Remplacement complet : tous les champs sont attendus, comme à la création. */
	public function modifier(string $id): void
	{
		if ($this->trouverOu404((int)$id) === null) {
			return;
		}
		$donnees = $this->lireDonnees();
		if ($donnees === null) {
			return;
		}
		$this->model->modifier((int)$id, $donnees);
		$this->repondre($this->model->trouver((int)$id));
	}

	/** Suppression logique : l'article part dans la corbeille du site. */
	public function supprimer(string $id): void
	{
		$article = $this->trouverOu404((int)$id);
		if ($article === null) {
			return;
		}
		$this->model->supprimer((int)$id);
		journaliser('article_supprime', 'article', (int)$id, ['nom' => $article['nom']]);
		Reponse::vide();
	}

	public function verbeInterdit(): void
	{
		Reponse::erreurV2(405, 'VERBE_NON_AUTORISE', 'Verbe non autorisé');
	}

	private function repondre(array $article, int $code = 200): void
	{
		Reponse::ok(['data' => ArticlePresenterV2::presenter($article)], $code);
	}

	/** Corps JSON validé par le modèle, ou null après avoir répondu 400. */
	private function lireDonnees(): ?array
	{
		$corps = json_decode(Flight::request()->getBody(), true);
		if (!is_array($corps)) {
			Reponse::erreurV2(400, 'JSON_INVALIDE', 'Corps JSON invalide');
			return null;
		}

		// En v2, le prix est un objet : {"valeur": 15000, "devise": "MGA"}
		$prix = $corps['prix'] ?? null;
		$prixCorrect = isset($prix['valeur'], $prix['devise']) && $prix['devise'] === 'MGA';
		// Le modèle attend un nombre simple
		$corps['prix'] = $prixCorrect ? $prix['valeur'] : '';

		$categories = new CategoryModel(Flight::db());
		[$donnees, $erreurs] = $this->model->valider($corps, $categories->ids());
		if (!$prixCorrect) {
			$erreurs['prix'] = 'Objet attendu : {"valeur": 15000, "devise": "MGA"}.';
		}
		if ($erreurs !== []) {
			$this->erreurValidation($erreurs);
			return null;
		}
		return $donnees;
	}

	/** @param array<string,string> $champs */
	private function erreurValidation(array $champs): void
	{
		Reponse::erreurV2(400, 'VALIDATION', 'Données invalides', $champs);
	}

	/** Article, ou null après avoir répondu 404. */
	private function trouverOu404(int $id): ?array
	{
		$article = $this->model->trouver($id);
		if ($article === null) {
			Reponse::erreurV2(404, 'INTROUVABLE', 'Article introuvable');
		}
		return $article;
	}
}
