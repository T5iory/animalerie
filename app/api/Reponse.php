<?php

namespace app\api;

use Flight;

/**
 * Réponses JSON de l'API. Le format d'erreur dépend de la version :
 * v1 = un simple message, v2 = un objet détaillé champ par champ.
 */
class Reponse
{
	private const OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

	public static function ok($data, int $code = 200): void
	{
		Flight::json($data, $code, true, 'utf-8', self::OPTIONS);
	}

	/** 204 : succès sans corps (suppression). */
	public static function vide(): void
	{
		Flight::response()->status(204);
	}

	public static function erreurV1(string $message, int $code): void
	{
		self::ok(['erreur' => $message], $code);
	}

	/** @param array<string,string> $champs  nom du champ => message */
	public static function erreurV2(int $code, string $type, string $message, array $champs = []): void
	{
		// (object) : sans détail, « champs » reste un objet JSON {} et non un tableau []
		self::ok(['erreur' => ['code' => $type, 'message' => $message, 'champs' => (object)$champs]], $code);
	}
}
