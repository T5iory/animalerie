<?php

// Routes API des articles (membre B) : groupes /api/v1 et /api/v2.

use app\api\v1\ArticleControllerV1;

Flight::group('/api/v1', function () {
	Flight::route('GET /articles', [ArticleControllerV1::class, 'lister']);
	Flight::route('GET /articles/@id:[0-9]+', [ArticleControllerV1::class, 'lire']);
});
