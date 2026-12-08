<?php

namespace app\controllers;

use app\models\OrderModel;
use app\models\ProductModel;
use app\models\VenteException;
use Flight;
use flight\Engine;
use PDO;

/**
 * Panier du site (visiteur) et commande en ligne (client connecté).
 * Le panier ne garde que « id article => quantité » en session ; prix, stock et
 * disponibilité sont toujours relus en base. La commande passe par
 * OrderModel::creer() : même transaction et mêmes contrôles qu'une vente en boutique.
 */
class CartController
{
	private Engine $app;
	private ProductModel $produits;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->produits = new ProductModel(Flight::db());
	}

	public function index(): void
	{
		[$lignes, $total] = $this->contenu();
		rendrePage('Mon panier', $lignes === []
			? rendreVue('cart/empty')
			: rendreVue('cart/index', ['produits' => $lignes, 'total' => $total]));
	}

	public function ajouter(): void
	{
		verifierCsrf();
		$productId = (int)(Flight::request()->data->product_id ?? 0);
		$quantite = max(1, (int)(Flight::request()->data->quantite ?? 1));
		$produit = $this->vendable($productId, '/');

		// Le stock est comparé à la quantité TOTALE (déjà dans le panier + ajout)
		$dejaDansPanier = panier()[$productId] ?? 0;
		if ($dejaDansPanier + $quantite > (int)$produit['stock']) {
			flash('erreur', 'Stock insuffisant pour « ' . $produit['nom'] . ' » : ' . (int)$produit['stock'] . ' disponible(s), ' . $dejaDansPanier . ' déjà dans votre panier.');
			rediriger('/panier');
		}

		ajouterAuPanier($productId, $quantite);
		flash('succes', '« ' . $produit['nom'] . ' » ajouté au panier.');
		rediriger('/panier');
	}

	public function modifier(): void
	{
		verifierCsrf();
		$productId = (int)(Flight::request()->data->product_id ?? 0);
		$quantite = (int)(Flight::request()->data->quantite ?? 0);

		if ($quantite <= 0) {
			supprimerDuPanier($productId);
			flash('succes', 'Article retiré du panier.');
			rediriger('/panier');
		}
		$produit = $this->vendable($productId, '/panier');
		if ($quantite > (int)$produit['stock']) {
			flash('erreur', 'Stock insuffisant pour « ' . $produit['nom'] . ' » : ' . (int)$produit['stock'] . ' disponible(s).');
			rediriger('/panier');
		}

		modifierQuantite($productId, $quantite);
		flash('succes', 'Panier mis à jour.');
		rediriger('/panier');
	}

	public function supprimer(): void
	{
		verifierCsrf();
		supprimerDuPanier((int)(Flight::request()->data->product_id ?? 0));
		flash('succes', 'Article retiré du panier.');
		rediriger('/panier');
	}

	public function vider(): void
	{
		verifierCsrf();
		viderPanier();
		flash('succes', 'Panier vidé.');
		rediriger('/panier');
	}

	public function checkout(): void
	{
		[$lignes, $total] = $this->contenu();
		if ($lignes === []) {
			flash('erreur', 'Votre panier est vide.');
			rediriger('/');
		}
		$session = exigerClientConnectePourCommande();
		$client = (new \app\models\CustomerModel(Flight::db()))->trouver((int)$session['id']);
		if ($client === null) {
			unset($_SESSION['client']);
			flash('erreur', 'Votre compte n\'est plus actif.');
			rediriger('/client/connexion');
		}

		rendrePage('Validation de commande', rendreVue('cart/checkout', [
			'produits' => $lignes,
			'total'    => $total,
			'client'   => $client,
		]));
	}

	public function valider(): void
	{
		verifierCsrf();
		$client = exigerClientConnecte();

		// Double clic sur « Confirmer » : la commande n'est pas créée deux fois
		if (!jetonEnvoiValide()) {
			flash('succes', 'Votre commande a déjà été enregistrée.');
			rediriger('/client/mon-compte');
		}

		$panier = panier();
		if ($panier === []) {
			flash('erreur', 'Votre panier est vide.');
			rediriger('/');
		}

		try {
			consommerJetonEnvoi();
			// Commande en ligne : pas de vendeur, statut « en cours » (paiement au retrait / à la livraison)
			$id = (new OrderModel(Flight::db()))->creer((int)$client['id'], null, $panier, 'en_cours');
		} catch (VenteException $e) {
			flash('erreur', 'Commande non enregistrée : ' . $e->getMessage() . ' Ajustez votre panier puis réessayez.');
			rediriger('/panier');
		}

		viderPanier();
		flash('succes', 'Commande n° ' . $id . ' enregistrée. Merci ! Elle sera payée au retrait en boutique.');
		// Redirection après POST : un rafraîchissement ne renvoie pas la commande
		rediriger('/client/commande/' . $id);
	}

	/**
	 * Lignes du panier relues en base. Les articles supprimés ou retirés de la vente
	 * entre-temps sont enlevés du panier (avec un message), jamais commandés en silence.
	 *
	 * @return array{0: list<array>, 1: float}
	 */
	private function contenu(): array
	{
		$panier = panier();
		if ($panier === []) {
			return [[], 0.0];
		}
		$ids = array_map('intval', array_keys($panier));
		$stmt = Flight::db()->prepare(
			'SELECT p.*, c.nom AS categorie FROM products p JOIN categories c ON c.id = p.category_id
			 WHERE p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
			   AND p.deleted_at IS NULL AND p.disponible = 1'
		);
		$stmt->execute($ids);

		$lignes = [];
		$total = 0.0;
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
			$p['quantite_panier'] = (int)$panier[$p['id']];
			$p['sous_total'] = (float)$p['prix'] * $p['quantite_panier'];
			$total += $p['sous_total'];
			$lignes[] = $p;
		}

		if (count($lignes) !== count($panier)) {
			foreach (array_diff($ids, array_map('intval', array_column($lignes, 'id'))) as $absent) {
				supprimerDuPanier($absent);
			}
			flash('alerte', 'Certains articles ne sont plus disponibles et ont été retirés de votre panier.');
		}
		return [$lignes, $total];
	}

	/** Article existant et en vente, sinon message + redirection. */
	private function vendable(int $productId, string $siRefus): array
	{
		$produit = $this->produits->trouver($productId);
		if ($produit === null || (int)$produit['disponible'] !== 1) {
			flash('erreur', 'Cet article n\'est pas disponible à la vente.');
			rediriger($siRefus);
		}
		return $produit;
	}
}
