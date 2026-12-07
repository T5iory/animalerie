<?php

use app\controllers\Cooperativecontroller;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {

	$router->get('/insert', function () use ($app) {

		$model = new \app\models\Cooperativemodels(Flight::db());

		$vehicules = $model->selectvehicule();
		$chauffeurs = $model->selectchauffeur();

		$app->render('insertion', [
			'vehicules' => $vehicules,
			'chauffeurs' => $chauffeurs
		]);
	});


	$router->post('/insertionbase', function () use ($app) {
		$controller = new \app\controllers\Cooperativecontroller($app);
		$controller->insertdonnees();
	});

	$router->get('/produit', function () use ($app) {
		$controller = new \app\controllers\Animaleriecontroller($app);
		$controller->getAllproduct();
	});

	$router->get('/categorie/@id:[0-9]+', function ($id) use ($app) {
		$controller = new \app\controllers\Animaleriecontroller($app);
		$controller->getProductByCategory($id);
	});


	$router->get('/', function () use ($app) {
		$controller = new \app\controllers\Animaleriecontroller($app);
		$controller->getAllcategories();
	});

	$router->get('/trajetrentable', function () use ($app) {
		$app->render('Trajet', ['trajetR' => Cooperativecontroller::TrajetRentableParJour()]);
	});

	$router->get('/VoitureDispo', function () use ($app) {
		$controller = new app\controllers\Cooperativecontroller($app);
		$controller->VoitureDisp();
	});


	$router->get('/ListevoitureParJ', function () use ($app) {
		$controller = new app\controllers\Cooperativecontroller($app);
		$controller->getListV();
	});

	$router->get('/BeneficeVoiture', function () use ($app) {
		$controller = new app\controllers\Cooperativecontroller($app);
		$controller->Benefice();
	});

	$router->get('/BeneficeJour', function () use ($app) {
		$controller = new app\controllers\Cooperativecontroller($app);
		$controller->BeneficeJournaliere();
	});

	$router->get('/clients', function () use ($app) {
		$controller = new \app\controllers\Animaleriecontroller($app);
		$controller->getClients();
	});

	$router->get('/client/@id:[0-9]+', function ($id) use ($app) {
		$controller = new \app\controllers\Animaleriecontroller($app);
		$controller->getClientDetail($id);
	});


	/* $router->get('/', function() use ($app) {
		$app->render('accueil', [ 'products' => ApiProjectDbController::getProducts() ]);
	});

	$router->get('/produit/@id:[0-9]', function($id) use ($app) {
		$app->render('produit', [ 'product' => ApiProjectDbController::getProduct($id) ]);
	});
 */
	/* $router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	}); */

	$router->get('/inscription', function () use ($app) {
		$controller = new \app\controllers\Authcontroller($app);
		$controller->formulaire();
	});

	$router->post('/inscription', function () use ($app) {
		$controller = new \app\controllers\Authcontroller($app);
		$controller->inscrire();
	});

	$router->get('/connexion', function () use ($app) {
		$controller = new \app\controllers\Authcontroller($app);
		$controller->formulaireConnexion();
	});

	$router->post('/connexion', function () use ($app) {
		$controller = new \app\controllers\Authcontroller($app);
		$controller->connecter();
	});

	$router->get('/deconnexion', function () use ($app) {
		$controller = new \app\controllers\Authcontroller($app);
		$controller->deconnecter();
	});

}, [SecurityHeadersMiddleware::class]);