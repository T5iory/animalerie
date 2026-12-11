<?php

namespace app\controllers;

use app\models\OrderModel;
use app\models\SubmissionTokenModel;
use app\models\VenteException;
use Flight;
use flight\Engine;
use PDO;

/**
 * Ventes saisies en boutique (A, niveau 2) : liste filtrée, détail, création, statut.
 */
class SaleController
{
	/** Nombre de lignes proposées dans le formulaire de vente. */
	private const NB_LIGNES = 5;

	/** Route enregistrée avec le jeton du formulaire (protection contre les doublons). */
	private const ROUTE_CREATION = '/ventes';

	private Engine $app;
	private OrderModel $model;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new OrderModel(Flight::db());
	}

	public function index(): void
	{
		$user = exigerDroit('ventes.voir');
		memoriserListe('ventes');

		$q = Flight::request()->query;
		$filtres = [
			'statut' => isset(STATUTS_VENTE[(string)$q->statut]) ? (string)$q->statut : '',
			'du'     => self::date((string)($q->du ?? '')),
			'au'     => self::date((string)($q->au ?? '')),
			'q'      => trim((string)($q->q ?? '')),
			'retard' => $q->retard === '1' ? '1' : '',
		];
		$tri   = array_key_exists((string)$q->tri, OrderModel::COLONNES_TRI) ? (string)$q->tri : 'date';
		$ordre = strtoupper((string)($q->ordre ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
		$resultat = $this->model->lister(pageDemandee(), PAR_PAGE, $filtres, $tri, $ordre);

		rendrePage(t('menu.ventes'), rendreVue('ventes/list', $resultat + [
			'filtres' => $filtres, 'tri' => $tri, 'ordre' => $ordre, 'user' => $user,
		]));
	}

	public function show(string $id): void
	{
		$user = exigerDroit('ventes.voir');
		$vente = $this->model->trouver((int)$id);
		if ($vente === null) {
			pageErreur(404, 'La vente n° ' . (int)$id . ' n\'existe pas.', urlListe('ventes', '/ventes'), 'Retour aux ventes');
		}
		rendrePage(t('titre.vente', ['id' => (int)$id]), rendreVue('ventes/show', [
			'vente'       => $vente,
			'transitions' => OrderModel::TRANSITIONS[$vente['statut']] ?? [],
			'historique'  => $this->model->historique((int)$id),
			'user'        => $user,
			'urlListe'    => urlListe('ventes', '/ventes'),
		]));
	}

	public function createForm(): void
	{
		exigerDroit('ventes.creer');
		$user = exigerEmailVerifie();
		$client = (int)(Flight::request()->query->client ?? 0);
		$this->afficherFormulaire(['customer_id' => $client, 'statut' => 'payee', 'lignes' => []], [], $user);
	}

	public function store(): void
	{
		exigerDroit('ventes.creer');
		$user = exigerEmailVerifie();
		verifierCsrf();

		// Même jeton qu'un envoi déjà enregistré : on renvoie vers la vente existante
		$jetons = new SubmissionTokenModel(Flight::db());
		$jeton = jetonEnvoiRecu();
		$dejaCreee = $jetons->resultat($jeton, (int)$user['id'], self::ROUTE_CREATION);
		if ($dejaCreee !== null) {
			flash('info', t('flash.doublon_vente', ['id' => $dejaCreee]));
			terminerCreation('doublon', '/ventes/' . $dejaCreee);
		}
		if ($jeton === '' || !jetonEnvoiValide()) {
			// Jeton inconnu (page ouverte depuis trop longtemps) : impossible d'exclure un doublon
			flash('erreur', t('flash.formulaire_perime'));
			terminerCreation('doublon', '/ventes/nouvelle');
		}

		$data = Flight::request()->data;
		$saisie = [
			'customer_id' => (int)($data->customer_id ?? 0),
			'statut'      => in_array($data->statut, ['en_cours', 'payee'], true) ? (string)$data->statut : 'payee',
			'lignes'      => [],
		];
		$erreurs = [];

		// Lignes : on additionne si le même article est choisi deux fois
		$produits = (array)($data->produit ?? []);
		$quantitesSaisies = (array)($data->quantite ?? []);
		$quantites = [];
		foreach ($produits as $i => $productId) {
			$productId = (int)$productId;
			$brut = trim((string)($quantitesSaisies[$i] ?? ''));
			if ($productId <= 0) {
				continue;
			}
			$saisie['lignes'][] = ['produit' => $productId, 'quantite' => $brut];
			if (!preg_match('/^[1-9]\d{0,3}$/', $brut)) {
				$erreurs['lignes'] = 'Chaque quantité doit être un nombre entier supérieur à 0.';
				continue;
			}
			$quantites[$productId] = ($quantites[$productId] ?? 0) + (int)$brut;
		}
		if ($saisie['customer_id'] <= 0) {
			$erreurs['customer_id'] = 'Choisissez le client.';
		}
		if ($quantites === [] && !isset($erreurs['lignes'])) {
			$erreurs['lignes'] = 'Ajoutez au moins un article.';
		}

		if ($erreurs === []) {
			try {
				$id = $jetons->creerUneFois($jeton, (int)$user['id'], self::ROUTE_CREATION, fn(): int =>
					$this->model->creer($saisie['customer_id'], (int)$user['id'], $quantites, $saisie['statut']));
				consommerJetonEnvoi();
				flash('succes', t('flash.vente_enregistree', ['id' => $id]));
				terminerCreation('ok', '/ventes/' . $id);
			} catch (VenteException $e) {
				$erreurs['lignes'] = $e->getMessage();
			}
		}

		if (requeteFetch()) {
			// La page garde son jeton (non consommé) : le formulaire corrigé peut être renvoyé
			repondreJson(['statut' => 'erreur', 'message' => t('reseau.champs'), 'erreurs' => $erreurs], 422);
		}
		$this->app->response()->status(422);
		$this->afficherFormulaire($saisie, $erreurs, $user);
	}

	public function updateStatus(string $id): void
	{
		$user = exigerDroit('ventes.statut');
		verifierCsrf();
		$statut = (string)(Flight::request()->data->statut ?? '');
		try {
			$this->model->changerStatut((int)$id, $statut, (int)$user['id']);
			if ($statut === 'annulee') {
				journaliser('vente_annulee', 'vente', (int)$id);
			}
			flash('succes', $statut === 'annulee'
				? t('flash.vente_annulee', ['id' => (int)$id])
				: 'Vente n° ' . (int)$id . ' marquée « ' . (STATUTS_VENTE[$statut] ?? $statut) . ' ».');
		} catch (VenteException $e) {
			flash('erreur', $e->getMessage());
		}
		rediriger('/ventes/' . (int)$id);
	}

	private function afficherFormulaire(array $saisie, array $erreurs, array $user): void
	{
		$db = Flight::db();
		rendrePage(t('titre.nouvelle_vente'), rendreVue('ventes/form', [
			'saisie'   => $saisie,
			'erreurs'  => $erreurs,
			'nbLignes' => max(self::NB_LIGNES, count($saisie['lignes'])),
			'clients'  => $db->query(
				"SELECT id, prenom || ' ' || nom AS libelle, telephone FROM customers WHERE deleted_at IS NULL ORDER BY nom, prenom"
			)->fetchAll(PDO::FETCH_ASSOC),
			// Seuls les articles vendables sont proposés (en vente et en stock)
			'produits' => $db->query(
				'SELECT p.id, p.nom, p.prix, p.stock, c.nom AS categorie FROM products p
				 JOIN categories c ON c.id = p.category_id
				 WHERE p.deleted_at IS NULL AND p.disponible = 1 AND p.stock > 0
				 ORDER BY c.nom, p.nom'
			)->fetchAll(PDO::FETCH_ASSOC),
			'urlListe' => urlListe('ventes', '/ventes'),
			'user'     => $user,
		]));
	}

	/** Date AAAA-MM-JJ valide, sinon chaîne vide (le filtre est ignoré). */
	public static function date(string $valeur): string
	{
		$d = \DateTime::createFromFormat('!Y-m-d', $valeur);
		return ($d !== false && $d->format('Y-m-d') === $valeur) ? $valeur : '';
	}
}
