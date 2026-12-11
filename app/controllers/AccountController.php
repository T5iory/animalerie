<?php

namespace app\controllers;

use app\models\UserModel;
use Flight;
use flight\Engine;

/**
 * Administration des comptes de l'équipe (A, niveau 2) : réservée à l'administrateur.
 * Le rôle est la seule donnée modifiable ici, et seulement par un admin, côté serveur.
 */
class AccountController
{
	private Engine $app;
	private UserModel $model;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->model = new UserModel(Flight::db());
	}

	public function index(): void
	{
		$user = exigerDroit('comptes.gerer');
		rendrePage('Comptes', rendreVue('comptes/list', $this->model->lister(pageDemandee()) + ['user' => $user]));
	}

	public function updateRole(string $id): void
	{
		$user = exigerDroit('comptes.gerer');
		verifierCsrf();

		// Pas d'auto-modification : un admin ne peut pas se retirer ses propres droits par erreur
		if ((int)$id === (int)$user['id']) {
			flash('erreur', 'Vous ne pouvez pas changer votre propre rôle.');
			rediriger('/comptes');
		}

		$role = (string)(Flight::request()->data->role ?? '');
		$ancienRole = $this->model->trouverParId((int)$id)['role'] ?? null;
		$erreur = $this->model->changerRole((int)$id, $role);
		if ($erreur !== null) {
			flash('erreur', $erreur);
		} else {
			if ($ancienRole !== $role) {
				journaliser('role_modifie', 'compte', (int)$id, ['ancien' => $ancienRole, 'nouveau' => $role]);
			}
			flash('succes', 'Rôle mis à jour : ' . ROLES[$role] . '.');
		}
		rediriger('/comptes');
	}
}
