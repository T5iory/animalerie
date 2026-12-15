<?php

namespace app\api\v2;

/** Article au format v2 : montant avec devise et date renommée. */
class ArticlePresenterV2
{
	public static function presenter(array $a): array
	{
		return [
			'id'            => (int)$a['id'],
			'nom'           => $a['nom'],
			'description'   => $a['description'],
			'prix'          => ['valeur' => (int)$a['prix'], 'devise' => 'MGA'],
			'stock'         => (int)$a['stock'],
			'seuil_alerte'  => (int)$a['seuil_alerte'],
			'disponible'    => (int)$a['disponible'],
			'category_id'   => (int)$a['category_id'],
			'categorie'     => $a['categorie'],
			'image'         => $a['image'],
			'date_creation' => $a['created_at'],
		];
	}
}
