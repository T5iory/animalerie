<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\ProductModel;
use Flight;
use flight\Engine;

/**
 * Corbeille : clients et articles supprimés logiquement (deleted_at rempli).
 * - Restaurer : gestionnaire (clients et articles), administrateur (clients).
 * - Supprimer définitivement : administrateur seul, après une page de confirmation,
 *   et seulement si l'élément n'a aucune vente (règle des données liées : blocage).
 */
class TrashController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		$user = exigerConnexion();
		$purge = peut('corbeille.purger', $user);
		$voitClients = peut('clients.restaurer', $user) || $purge;
		$voitArticles = peut('articles.gerer', $user) || $purge;
		if (!$voitClients && !$voitArticles) {
			pageErreur(403, 'Votre rôle ne permet pas d\'accéder à la corbeille.');
		}

		rendrePage(t('menu.corbeille'), rendreVue('trash/index', [
			// Deux listes sur la même page : chacune a son propre numéro de page
			'clients'  => $voitClients ? (new CustomerModel(Flight::db()))->listerSupprimes(pageDemandee('page_clients')) : null,
			'articles' => $voitArticles ? (new ProductModel(Flight::db()))->listerSupprimes(pageDemandee('page_articles')) : null,
			'user'     => $user,
		]));
	}

	/** Page de confirmation avant une suppression définitive. */
	public function confirmPurge(string $type, string $id): void
	{
		exigerDroit('corbeille.purger');
		[$element, $libelle, $nbVentes] = $this->charger($type, (int)$id);

		rendrePage(t('titre.suppression_definitive'), rendreVue('trash/purge', [
			'type'     => $type,
			'id'       => (int)$id,
			'libelle'  => $libelle,
			'nbVentes' => $nbVentes,
			'pertes'   => self::pertes($type, $element),
		]));
	}

	public function purge(string $type, string $id): void
	{
		exigerDroit('corbeille.purger');
		verifierCsrf();
		[, $libelle, $nbVentes] = $this->charger($type, (int)$id);

		$resultat = $type === 'clients'
			? (new CustomerModel(Flight::db()))->supprimerDefinitivement((int)$id)
			: (new ProductModel(Flight::db()))->supprimerDefinitivement((int)$id);

		if ($resultat === 'ok') {
			if ($type === 'clients') {
				// Numéro seul : le nom d'un client supprimé définitivement ne doit pas rester dans le journal
				journaliser('client_purge', 'client', (int)$id);
			} else {
				journaliser('article_purge', 'article', (int)$id, ['nom' => $libelle]);
			}
			flash('succes', t('flash.supprime_definitivement', ['nom' => $libelle]));
		} elseif ($resultat === 'lie') {
			flash('erreur', t('flash.suppression_refusee', ['nom' => $libelle, 'n' => $nbVentes]));
		} else {
			flash('erreur', t('flash.absent_corbeille'));
		}
		rediriger('/corbeille');
	}

	/**
	 * Données effacées par une suppression définitive, affichées sur la page de confirmation.
	 *
	 * @return array<string,string>
	 */
	private static function pertes(string $type, array $element): array
	{
		$pertes = $type === 'clients'
			? [
				'Téléphone'   => (string)$element['telephone'],
				'E-mail'      => (string)$element['email'],
				'Adresse'     => (string)$element['adresse'],
				'Accès web'   => empty($element['password_hash']) ? '' : 'le compte du client sur le site',
			]
			: [
				'Description' => (string)$element['description'],
				'Prix'        => ariary($element['prix']),
				'Stock'       => (string)$element['stock'],
			];
		return array_filter($pertes, fn(string $valeur) => $valeur !== '');
	}

	/**
	 * Élément de la corbeille + libellé + nombre de ventes liées ; 404 sinon.
	 *
	 * @return array{0:array,1:string,2:int}
	 */
	private function charger(string $type, int $id): array
	{
		if ($type === 'clients') {
			$model = new CustomerModel(Flight::db());
			$element = $model->trouverSupprime($id);
			if ($element !== null) {
				return [$element, $element['prenom'] . ' ' . $element['nom'], $model->nombreVentesTotal($id)];
			}
		} elseif ($type === 'articles') {
			$model = new ProductModel(Flight::db());
			$element = $model->trouverSupprime($id);
			if ($element !== null) {
				return [$element, $element['nom'], $model->nombreLignesTotal($id)];
			}
		}
		pageErreur(404, 'Cet élément n\'est pas dans la corbeille.', '/corbeille', 'Retour à la corbeille');
	}
}
