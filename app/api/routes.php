<?php

// Routes de l'API : un fichier par ressource.

use app\api\Reponse;

require __DIR__ . '/routes_ventes.php';
require __DIR__ . '/routes_articles.php';

// Adresse inconnue : toujours en dernier
Flight::route('/api/v2/*', function () {
	Reponse::erreurV2(404, 'INTROUVABLE', 'Route introuvable');
});
Flight::route('/api/*', function () {
	Reponse::erreurV1('Route introuvable', 404);
});
