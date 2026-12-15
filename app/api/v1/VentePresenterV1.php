<?php

namespace app\api\v1;

/** Vente au format v1 : les champs tels que le modèle les fournit. */
class VentePresenterV1
{
	public static function presenter(array $v): array
	{
		return $v;
	}
}
