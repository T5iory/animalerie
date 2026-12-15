<?php

// Routes API des ventes (membre A) : groupes /api/v1 et /api/v2.

use app\api\DeprecationMiddleware;
use app\api\v1\VenteControllerV1;
use app\api\v2\VenteControllerV2;

Flight::group('/api/v1', function () {
	Flight::route('GET /ventes', [VenteControllerV1::class, 'lister']);
	Flight::route('GET /ventes/@id:[0-9]+', [VenteControllerV1::class, 'lire']);
	Flight::route('POST /ventes', [VenteControllerV1::class, 'creer']);
	Flight::route('PUT /ventes/@id:[0-9]+', [VenteControllerV1::class, 'modifier']);
	Flight::route('DELETE /ventes/@id:[0-9]+', [VenteControllerV1::class, 'supprimer']);
	// Autre verbe : 405
	Flight::route('/ventes', [VenteControllerV1::class, 'verbeInterdit']);
	Flight::route('/ventes/@id:[0-9]+', [VenteControllerV1::class, 'verbeInterdit']);
}, [new DeprecationMiddleware('/api/v2/ventes')]);

Flight::group('/api/v2', function () {
	Flight::route('GET /ventes', [VenteControllerV2::class, 'lister']);
	Flight::route('GET /ventes/@id:[0-9]+', [VenteControllerV2::class, 'lire']);
	Flight::route('POST /ventes', [VenteControllerV2::class, 'creer']);
	Flight::route('PUT /ventes/@id:[0-9]+', [VenteControllerV2::class, 'modifier']);
	Flight::route('DELETE /ventes/@id:[0-9]+', [VenteControllerV2::class, 'supprimer']);
	// Autre verbe : 405
	Flight::route('/ventes', [VenteControllerV2::class, 'verbeInterdit']);
	Flight::route('/ventes/@id:[0-9]+', [VenteControllerV2::class, 'verbeInterdit']);
});
