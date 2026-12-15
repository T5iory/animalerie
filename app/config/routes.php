<?php

use app\controllers\AccountController;
use app\controllers\AuthController;
use app\controllers\CatalogueController;
use app\controllers\CategoryController;
use app\controllers\CustomerAuthController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\EmailVerificationController;
use app\controllers\JournalController;
use app\controllers\PasswordResetController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\controllers\SaleController;
use app\controllers\TrashController;
use app\controllers\CartController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$ds = DIRECTORY_SEPARATOR;

require_once __DIR__ . $ds . '..' . $ds . 'utils' . $ds . 'helpers.php';

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {

	// ---------- Authentification ----------
	$router->get('/connexion', [new AuthController($app), 'formulaireConnexion']);
	$router->post('/connexion', [new AuthController($app), 'connecter']);
	$router->post('/deconnexion', [new AuthController($app), 'deconnecter']);
	$router->get('/inscription', [new AuthController($app), 'formulaireInscription']);
	$router->post('/inscription', [new AuthController($app), 'inscrire']);

	// ---------- Mot de passe oublié (accessible sans connexion) ----------
	$router->get('/mot-de-passe-oublie', [new PasswordResetController($app), 'formulaireDemande']);
	$router->post('/mot-de-passe-oublie', [new PasswordResetController($app), 'demander']);
	$router->get('/reinitialiser/@jeton:[A-Za-z0-9]+', [new PasswordResetController($app), 'formulaireReinitialisation']);
	$router->post('/reinitialiser/@jeton:[A-Za-z0-9]+', [new PasswordResetController($app), 'reinitialiser']);

	// ---------- Vérification de l'adresse e-mail (lien : sans connexion ; renvoi : connecté) ----------
	$router->get('/verifier-email/@jeton:[A-Za-z0-9]+', [new EmailVerificationController($app), 'confirmer']);
	$router->post('/verifier-email/renvoyer', [new EmailVerificationController($app), 'renvoyer']);

	// ---------- Accueil + catalogue (public : visiteur non connecté) ----------
	$router->get('/', [new CatalogueController($app), 'index']);
	$router->get('/credits-photos', function () {
		$photos = require __DIR__ . '/../utils/credits_photos.php';
		rendrePage('Crédits des photos', rendreVue('credits', ['photos' => $photos]));
	});

	// ---------- Clients (vendeur, gestionnaire, admin) ----------
	$router->get('/clients', [new CustomerController($app), 'index']);
	$router->get('/clients/nouveau', [new CustomerController($app), 'createForm']);
	$router->post('/clients', [new CustomerController($app), 'store']);
	$router->get('/clients/@id:[0-9]+', [new CustomerController($app), 'show']);
	$router->get('/clients/@id:[0-9]+/modifier', [new CustomerController($app), 'editForm']);
	$router->post('/clients/@id:[0-9]+', [new CustomerController($app), 'update']);
	// Suppression : gestionnaire et admin uniquement (vérifié côté serveur dans le contrôleur)
	$router->get('/clients/@id:[0-9]+/supprimer', [new CustomerController($app), 'confirmDelete']);
	$router->post('/clients/@id:[0-9]+/supprimer', [new CustomerController($app), 'destroy']);
	$router->post('/clients/@id:[0-9]+/restaurer', [new CustomerController($app), 'restore']);
	// Mot de passe du compte web du client (gestionnaire et admin)
	$router->get('/clients/@id:[0-9]+/mot-de-passe', [new CustomerController($app), 'passwordForm']);
	$router->post('/clients/@id:[0-9]+/mot-de-passe', [new CustomerController($app), 'updatePassword']);

	// ================================================================
	// Routes ajoutées par B. Chaque méthode appelée commence par
	// exigerDroit('…') : le droit est vérifié côté serveur sur CHAQUE
	// route, GET comme POST (voir la matrice DROITS dans app/utils/helpers.php).
	// ================================================================

	// ---------- Étape 3 : route de test avec paramètre ----------
	$router->get('/bonjour/@nom', function (string $nom) {
		// Le paramètre vient de l'URL : il est échappé avant affichage (pas de XSS)
		rendrePage('Bonjour', '<div class="carte"><h1>Bonjour ' . e($nom) . ' !</h1><p>Route de test <code>/bonjour/@nom</code>.</p></div>');
	});

	// ---------- Articles (voir : vendeur + gestionnaire ; gérer : gestionnaire) ----------
	$router->get('/articles', [new ProductController($app), 'index']);
	$router->get('/articles/nouveau', [new ProductController($app), 'createForm']);
	$router->post('/articles', [new ProductController($app), 'store']);
	$router->get('/articles/@id:[0-9]+', [new ProductController($app), 'show']);
	$router->get('/articles/@id:[0-9]+/modifier', [new ProductController($app), 'editForm']);
	$router->post('/articles/@id:[0-9]+', [new ProductController($app), 'update']);
	$router->get('/articles/@id:[0-9]+/supprimer', [new ProductController($app), 'confirmDelete']);
	$router->post('/articles/@id:[0-9]+/supprimer', [new ProductController($app), 'destroy']);
	$router->post('/articles/@id:[0-9]+/restaurer', [new ProductController($app), 'restore']);

	// ---------- Catégories (gestionnaire) ----------
	$router->get('/categories', [new CategoryController($app), 'index']);
	$router->get('/categories/nouvelle', [new CategoryController($app), 'createForm']);
	$router->post('/categories', [new CategoryController($app), 'store']);
	$router->get('/categories/@id:[0-9]+/modifier', [new CategoryController($app), 'editForm']);
	$router->post('/categories/@id:[0-9]+', [new CategoryController($app), 'update']);
	$router->get('/categories/@id:[0-9]+/supprimer', [new CategoryController($app), 'confirmDelete']);
	$router->post('/categories/@id:[0-9]+/supprimer', [new CategoryController($app), 'destroy']);

	// ---------- Ventes en boutique (A) : voir (tous), saisir (vendeur, gestionnaire), statut (gestionnaire) ----------
	$router->get('/ventes', [new SaleController($app), 'index']);
	$router->get('/ventes/nouvelle', [new SaleController($app), 'createForm']);
	$router->post('/ventes', [new SaleController($app), 'store']);
	$router->get('/ventes/@id:[0-9]+', [new SaleController($app), 'show']);
	$router->post('/ventes/@id:[0-9]+/statut', [new SaleController($app), 'updateStatus']);

	// ---------- Administration des comptes (admin) ----------
	$router->get('/comptes', [new AccountController($app), 'index']);
	$router->post('/comptes/@id:[0-9]+/role', [new AccountController($app), 'updateRole']);

	// ---------- Journal des actions sensibles (admin) ----------
	$router->get('/admin/journal', [new JournalController($app), 'index']);

	// ---------- Tableau de bord (gestionnaire) : affichage B, requêtes A ----------
	$router->get('/tableau-de-bord', [new DashboardController($app), 'index']);

	// ---------- Profil (tout utilisateur connecté) ----------
	$router->get('/profil', [new ProfileController($app), 'show']);
	$router->post('/profil', [new ProfileController($app), 'updateInfos']);
	$router->post('/profil/mot-de-passe', [new ProfileController($app), 'updatePassword']);
	$router->post('/profil/preferences', [new ProfileController($app), 'updatePreferences']);

	// ---------- Corbeille (restaurer : gestionnaire / admin ; supprimer définitivement : admin) ----------
	$router->get('/corbeille', [new TrashController($app), 'index']);
	// Suppression définitive : administrateur seul, page de confirmation puis POST
	$router->get('/corbeille/@type:clients|articles/@id:[0-9]+/supprimer-definitivement', [new TrashController($app), 'confirmPurge']);
	$router->post('/corbeille/@type:clients|articles/@id:[0-9]+/supprimer-definitivement', [new TrashController($app), 'purge']);

	// ---------- Panier d'achat (public) ----------
	$router->get('/panier', [new CartController($app), 'index']);
	$router->post('/panier/ajouter', [new CartController($app), 'ajouter']);
	$router->post('/panier/modifier', [new CartController($app), 'modifier']);
	$router->post('/panier/supprimer', [new CartController($app), 'supprimer']);
	$router->post('/panier/vider', [new CartController($app), 'vider']);
	$router->get('/panier/checkout', [new CartController($app), 'checkout']);
	$router->post('/panier/valider', [new CartController($app), 'valider']);

	// ---------- Authentification client (public) ----------
	$router->get('/client/connexion', [new CustomerAuthController($app), 'formulaireConnexion']);
	$router->post('/client/connexion', [new CustomerAuthController($app), 'connecter']);
	$router->post('/client/deconnexion', [new CustomerAuthController($app), 'deconnecter']);
	$router->get('/client/inscription', [new CustomerAuthController($app), 'formulaireInscription']);
	$router->post('/client/inscription', [new CustomerAuthController($app), 'inscrire']);
	$router->get('/client/mon-compte', [new CustomerAuthController($app), 'monCompte']);
	$router->get('/client/commande/@id:[0-9]+', [new CustomerAuthController($app), 'detailsCommande']);

}, [SecurityHeadersMiddleware::class]);

// API REST (JSON)
require __DIR__ . '/../api/routes.php';

// Page 404 pour toute adresse inexistante
$notFound = function () {
	Flight::response()->status(404);
	rendrePage('Page introuvable', '<div class="carte"><h1>404</h1><p>Cette page n\'existe pas.</p><p><a href="/">← Retour à l\'accueil</a></p></div>');
};
$router->get('*', $notFound);
$router->post('*', $notFound);
