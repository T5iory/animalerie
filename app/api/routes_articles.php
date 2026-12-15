<?php

// Routes API des articles (membre B) : groupes /api/v1 et /api/v2.

use app\api\DeprecationMiddleware;
use app\api\v1\ArticleControllerV1;
use app\api\v2\ArticleControllerV2;

Flight::group('/api/v1', function () {
	Flight::route('GET /articles', [ArticleControllerV1::class, 'lister']);
	Flight::route('GET /articles/@id:[0-9]+', [ArticleControllerV1::class, 'lire']);
	Flight::route('POST /articles', [ArticleControllerV1::class, 'creer']);
	Flight::route('PUT /articles/@id:[0-9]+', [ArticleControllerV1::class, 'modifier']);
	Flight::route('DELETE /articles/@id:[0-9]+', [ArticleControllerV1::class, 'supprimer']);
	// Autre verbe : 405
	Flight::route('/articles', [ArticleControllerV1::class, 'verbeInterdit']);
	Flight::route('/articles/@id:[0-9]+', [ArticleControllerV1::class, 'verbeInterdit']);
}, [new DeprecationMiddleware('/api/v2/articles')]);

Flight::group('/api/v2', function () {
	Flight::route('GET /articles', [ArticleControllerV2::class, 'lister']);
	Flight::route('GET /articles/@id:[0-9]+', [ArticleControllerV2::class, 'lire']);
	Flight::route('POST /articles', [ArticleControllerV2::class, 'creer']);
	Flight::route('PUT /articles/@id:[0-9]+', [ArticleControllerV2::class, 'modifier']);
	Flight::route('DELETE /articles/@id:[0-9]+', [ArticleControllerV2::class, 'supprimer']);
	// Autre verbe : 405
	Flight::route('/articles', [ArticleControllerV2::class, 'verbeInterdit']);
	Flight::route('/articles/@id:[0-9]+', [ArticleControllerV2::class, 'verbeInterdit']);
});
