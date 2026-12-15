<?php

namespace app\api;

use Flight;

/**
 * Annonce le retrait de la v1 par des en-têtes HTTP. À passer en 3e argument du groupe /api/v1.
 */
class DeprecationMiddleware
{
	private string $remplacant;

	/** @param string $remplacant  adresse de remplacement, ex. /api/v2/articles */
	public function __construct(string $remplacant = '/api/v2')
	{
		$this->remplacant = $remplacant;
	}

	public function before(array $params): void
	{
		$reponse = Flight::response();
		$reponse->header('Deprecation', 'true');
		$reponse->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
		$reponse->header('Link', '<' . $this->remplacant . '>; rel="successor-version"');
	}
}
