<?php

namespace app\controllers;

use app\models\ProductModel;
use Flight;
use flight\Engine;

/**
 * Gestion du panier d'achat pour les visiteurs et clients.
 */
class CartController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/**
	 * Affiche le panier.
	 */
	public function index(): void
	{
		$panier = panier();
		$produits = [];

		if (!empty($panier)) {
			$productModel = new ProductModel(Flight::db());
			$productIds = array_keys($panier);
			$placeholders = str_repeat('?,', count($productIds) - 1) . '?';

			$stmt = Flight::db()->prepare(
				"SELECT p.*, c.nom AS categorie FROM products p
				 JOIN categories c ON c.id = p.category_id
				 WHERE p.id IN ($placeholders) AND p.deleted_at IS NULL"
			);
			$stmt->execute($productIds);
			$produits = $stmt->fetchAll(\PDO::FETCH_ASSOC);

			// Associer les quantités du panier
			foreach ($produits as &$p) {
				$p['quantite_panier'] = $panier[$p['id']];
				$p['sous_total'] = $p['prix'] * $panier[$p['id']];
			}
		}

		$total = array_sum(array_column($produits, 'sous_total'));

		if (empty($produits)) {
			$contenu = rendreVue('cart/empty');
		} else {
			$contenu = rendreVue('cart/index', [
				'produits' => $produits,
				'total' => $total,
			]);
		}

		rendrePage('Mon panier', $contenu);
	}

	/**
	 * Ajoute un produit au panier.
	 */
	public function ajouter(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();

		$productId = (int)(Flight::request()->data->product_id ?? 0);
		$quantite = max(1, (int)(Flight::request()->data->quantite ?? 1));

		// Vérifier que le produit existe et est disponible
		$productModel = new ProductModel(Flight::db());
		$produit = $productModel->trouver($productId);

		if ($produit === null) {
			flash('erreur', 'Ce produit n\'existe pas.');
			rediriger('/');
		}

		if (!$produit['disponible']) {
			flash('erreur', 'Ce produit n\'est pas disponible à la vente.');
			rediriger('/');
		}

		if ($produit['stock'] < $quantite) {
			flash('erreur', 'Stock insuffisant pour ce produit.');
			rediriger('/');
		}

		ajouterAuPanier($productId, $quantite);
		flash('succes', 'Produit ajouté au panier.');
		rediriger('/panier');
	}

	/**
	 * Modifie la quantité d'un produit dans le panier.
	 */
	public function modifier(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();

		$productId = (int)(Flight::request()->data->product_id ?? 0);
		$quantite = (int)(Flight::request()->data->quantite ?? 0);

		// Vérifier que le produit existe
		$productModel = new ProductModel(Flight::db());
		$produit = $productModel->trouver($productId);

		if ($produit === null) {
			flash('erreur', 'Ce produit n\'existe pas.');
			rediriger('/panier');
		}

		if ($quantite > 0 && $produit['stock'] < $quantite) {
			flash('erreur', 'Stock insuffisant pour ce produit.');
			rediriger('/panier');
		}

		modifierQuantite($productId, $quantite);
		flash('succes', 'Panier mis à jour.');
		rediriger('/panier');
	}

	/**
	 * Supprime un produit du panier.
	 */
	public function supprimer(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();

		$productId = (int)(Flight::request()->data->product_id ?? 0);
		supprimerDuPanier($productId);
		flash('succes', 'Produit supprimé du panier.');
		rediriger('/panier');
	}

	/**
	 * Vide le panier.
	 */
	public function vider(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();
		viderPanier();
		flash('succes', 'Panier vidé.');
		rediriger('/panier');
	}

	/**
	 * Affiche le formulaire de checkout.
	 */
	public function checkout(): void
	{
		$panier = panier();
		if (empty($panier)) {
			flash('erreur', 'Votre panier est vide.');
			rediriger('/');
		}

		// Exiger que le client soit connecté
		$client = exigerClientConnectePourCommande();

		// Récupérer les produits du panier avec leurs détails
		$productModel = new ProductModel(Flight::db());
		$productIds = array_keys($panier);
		$placeholders = str_repeat('?,', count($productIds) - 1) . '?';

		$stmt = Flight::db()->prepare(
			"SELECT p.*, c.nom AS categorie FROM products p
			 JOIN categories c ON c.id = p.category_id
			 WHERE p.id IN ($placeholders) AND p.deleted_at IS NULL"
		);
		$stmt->execute($productIds);
		$produits = $stmt->fetchAll(\PDO::FETCH_ASSOC);

		foreach ($produits as &$p) {
			$p['quantite_panier'] = $panier[$p['id']];
			$p['sous_total'] = $p['prix'] * $panier[$p['id']];
		}

		$total = array_sum(array_column($produits, 'sous_total'));

		$contenu = rendreVue('cart/checkout', [
			'produits' => $produits,
			'total' => $total,
			'client' => $client,
		]);

		rendrePage('Validation de commande', $contenu);
	}

	/**
	 * Traite la commande.
	 */
	public function valider(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();

		$panier = panier();
		if (empty($panier)) {
			flash('erreur', 'Votre panier est vide.');
			rediriger('/');
		}

		// Exiger que le client soit connecté
		$client = exigerClientConnecte();

		// Récupérer les produits et vérifier le stock
		$productModel = new ProductModel(Flight::db());
		$productIds = array_keys($panier);
		$placeholders = str_repeat('?,', count($productIds) - 1) . '?';

		$stmt = Flight::db()->prepare(
			"SELECT * FROM products WHERE id IN ($placeholders) AND deleted_at IS NULL"
		);
		$stmt->execute($productIds);
		$produits = $stmt->fetchAll(\PDO::FETCH_ASSOC);

		// Vérifier le stock pour chaque produit
		foreach ($produits as $p) {
			$qtePanier = $panier[$p['id']];
			if ($p['stock'] < $qtePanier) {
				flash('erreur', 'Stock insuffisant pour : ' . $p['nom']);
				rediriger('/panier');
			}
		}

		// Calculer le total
		$total = 0;
		foreach ($produits as $p) {
			$total += $p['prix'] * $panier[$p['id']];
		}

		// Créer la commande
		Flight::db()->beginTransaction();
		try {
			// Utiliser un user_id par défaut (admin ou vendeur) pour les commandes web
			$stmt = Flight::db()->prepare('SELECT id FROM users WHERE role = ? LIMIT 1');
			$stmt->execute(['admin']);
			$userId = $stmt->fetchColumn();
			if ($userId === false) {
				$stmt = Flight::db()->prepare('SELECT id FROM users LIMIT 1');
				$stmt->execute();
				$userId = $stmt->fetchColumn();
			}

			$stmt = Flight::db()->prepare(
				'INSERT INTO orders (customer_id, user_id, statut, total) VALUES (?, ?, ?, ?)'
			);
			$stmt->execute([$client['id'], $userId, 'payee', $total]);
			$orderId = (int)Flight::db()->lastInsertId();

			// Créer les lignes de commande et décrémenter le stock
			foreach ($produits as $p) {
				$qtePanier = $panier[$p['id']];
				$prixUnitaire = $p['prix'];

				$stmt = Flight::db()->prepare(
					'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)'
				);
				$stmt->execute([$orderId, $p['id'], $qtePanier, $prixUnitaire]);

				// Décrémenter le stock
				$stmt = Flight::db()->prepare(
					'UPDATE products SET stock = stock - ? WHERE id = ?'
				);
				$stmt->execute([$qtePanier, $p['id']]);
			}

			Flight::db()->commit();
		} catch (\Exception $e) {
			Flight::db()->rollBack();
			flash('erreur', 'Une erreur est survenue lors de la validation de la commande.');
			rediriger('/panier');
		}

		// Vider le panier
		viderPanier();

		// Afficher la confirmation
		$contenu = rendreVue('cart/success', [
			'orderId' => $orderId,
			'total' => $total,
		]);

		rendrePage('Commande confirmée', $contenu);
	}
}
