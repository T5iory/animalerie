<?php

namespace app\api\v2;

/** Vente au format v2 : montants avec devise et date renommée. */
class VentePresenterV2
{
	public static function presenter(array $v): array
	{
		$vente = [
			'id'          => (int)$v['id'],
			'customer_id' => (int)$v['customer_id'],
			'client'      => $v['client'],
			'total'       => self::montant($v['total']),
			'statut'      => $v['statut'],
			'vendeur'     => $v['vendeur'],
			'date_vente'  => $v['created_at'],
		];

		// La liste ne contient pas le détail ; une vente seule, si
		if (isset($v['lignes'])) {
			$vente['telephone'] = $v['telephone'];
			$vente['lignes'] = [];
			foreach ($v['lignes'] as $ligne) {
				$ligne['prix_unitaire'] = self::montant($ligne['prix_unitaire']);
				$vente['lignes'][] = $ligne;
			}
		}
		return $vente;
	}

	private static function montant($valeur): array
	{
		return ['valeur' => (int)$valeur, 'devise' => 'MGA'];
	}
}
