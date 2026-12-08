<?php

namespace app\controllers;

use app\models\CustomerModel;
use Flight;
use flight\Engine;

/**
 * Authentification des clients sur le site web (séparée du staff).
 */
class CustomerAuthController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/**
	 * Affiche le formulaire de connexion client.
	 */
	public function formulaireConnexion(): void
	{
		// Si déjà connecté, rediriger vers le compte
		if (estClientConnecte()) {
			rediriger('/client/mon-compte');
		}

		// Récupérer les comptes clients avec mot de passe
		$customerModel = new CustomerModel(Flight::db());
		$stmt = Flight::db()->query(
			"SELECT nom, prenom, email FROM customers WHERE password_hash IS NOT NULL AND deleted_at IS NULL LIMIT 5"
		);
		$demoClients = $stmt->fetchAll(\PDO::FETCH_ASSOC);

		// Récupérer les comptes staff
		$stmt = Flight::db()->query('SELECT nom, email, role FROM users LIMIT 5');
		$demoStaff = $stmt->fetchAll(\PDO::FETCH_ASSOC);

		$contenu = rendreVue('customer_auth/login', [
			'demoClients' => $demoClients,
			'demoStaff' => $demoStaff,
		]);
		rendrePage('Connexion client', $contenu);
	}

	/**
	 * Traite la connexion client.
	 */
	public function connecter(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();

		$email = trim((string)(Flight::request()->data->email ?? ''));
		$password = (string)(Flight::request()->data->password ?? '');
		$retour = (string)(Flight::request()->data->retour ?? '/client/mon-compte');

		if ($email === '' || $password === '') {
			flash('erreur', 'Veuillez remplir tous les champs.');
			rediriger('/client/connexion?retour=' . urlencode($retour));
		}

		// Essayer d'abord dans customers
		$customerModel = new CustomerModel(Flight::db());
		$client = $customerModel->verifierMotDePasse($email, $password);

		// Si pas trouvé dans customers, essayer dans users (staff)
		if ($client === null) {
			$stmt = Flight::db()->prepare('SELECT * FROM users WHERE email = ?');
			$stmt->execute([$email]);
			$user = $stmt->fetch(\PDO::FETCH_ASSOC);

			if ($user !== null && password_verify($password, $user['password_hash'])) {
				// Staff trouvé - connecter comme client mais avec rôle staff
				demarrerSession();
				$_SESSION['client'] = [
					'id' => $user['id'],
					'nom' => $user['nom'],
					'prenom' => '',
					'telephone' => '',
					'email' => $user['email'],
					'adresse' => '',
					'role' => $user['role'],
					'is_staff' => true,
				];

				flash('succes', 'Bienvenue ' . e($user['nom']) . ' !');
				rediriger($retour);
			}
		}

		if ($client === null) {
			flash('erreur', 'Email ou mot de passe incorrect.');
			rediriger('/client/connexion?retour=' . urlencode($retour));
		}

		// Connecter le client en session
		demarrerSession();
		$_SESSION['client'] = $client;

		flash('succes', 'Bienvenue ' . e($client['prenom']) . ' !');
		rediriger($retour);
	}

	/**
	 * Déconnecte le client.
	 */
	public function deconnecter(): void
	{
		verifierCsrf();
		demarrerSession();
		unset($_SESSION['client']);
		flash('succes', 'Vous avez été déconnecté.');
		rediriger('/');
	}

	/**
	 * Affiche le formulaire d'inscription client.
	 */
	public function formulaireInscription(): void
	{
		// Si déjà connecté, rediriger vers le compte
		if (estClientConnecte()) {
			rediriger('/client/mon-compte');
		}

		$contenu = rendreVue('customer_auth/register');
		rendrePage('Inscription client', $contenu);
	}

	/**
	 * Traite l'inscription client.
	 */
	public function inscrire(): void
	{
		verifierCsrf();
		consommerJetonEnvoi();

		$data = [
			'nom' => trim((string)(Flight::request()->data->nom ?? '')),
			'prenom' => trim((string)(Flight::request()->data->prenom ?? '')),
			'telephone' => trim((string)(Flight::request()->data->telephone ?? '')),
			'email' => trim((string)(Flight::request()->data->email ?? '')),
			'adresse' => trim((string)(Flight::request()->data->adresse ?? '')),
		];
		$password = (string)(Flight::request()->data->password ?? '');
		$passwordConfirm = (string)(Flight::request()->data->password_confirm ?? '');

		// Validation
		$erreurs = [];
		if ($data['nom'] === '') {
			$erreurs['nom'] = 'Le nom est obligatoire.';
		}
		if ($data['prenom'] === '') {
			$erreurs['prenom'] = 'Le prénom est obligatoire.';
		}
		if ($data['telephone'] === '') {
			$erreurs['telephone'] = 'Le téléphone est obligatoire.';
		}
		if ($data['email'] === '') {
			$erreurs['email'] = 'L\'email est obligatoire.';
		}
		if ($password === '') {
			$erreurs['password'] = 'Le mot de passe est obligatoire.';
		} elseif (strlen($password) < 8) {
			$erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
		}
		if ($password !== $passwordConfirm) {
			$erreurs['password_confirm'] = 'Les mots de passe ne correspondent pas.';
		}

		if (!empty($erreurs)) {
			$contenu = rendreVue('customer_auth/register', [
				'donnees' => $data,
				'erreurs' => $erreurs,
			]);
			rendrePage('Inscription client', $contenu);
			return;
		}

		$customerModel = new CustomerModel(Flight::db());

		// Vérifier si l'email est déjà utilisé
		$existingClient = $customerModel->trouverParEmail($data['email']);
		if ($existingClient !== null) {
			flash('erreur', 'Cet email est déjà utilisé.');
			rediriger('/client/inscription');
		}

		// Validation supplémentaire via le modèle
		[$donneesValidees, $erreursModele] = $customerModel->valider($data);
		if (!empty($erreursModele)) {
			$contenu = rendreVue('customer_auth/register', [
				'donnees' => $data,
				'erreurs' => $erreursModele,
			]);
			rendrePage('Inscription client', $contenu);
			return;
		}

		// Créer le client avec mot de passe
		$clientId = $customerModel->creerAvecMotDePasse($donneesValidees, $password);

		// Connecter automatiquement le client
		$client = $customerModel->trouver($clientId);
		demarrerSession();
		$_SESSION['client'] = $client;

		flash('succes', 'Votre compte a été créé avec succès. Bienvenue ' . e($client['prenom']) . ' !');
		rediriger('/client/mon-compte');
	}

	/**
	 * Affiche le compte client avec l'historique des commandes.
	 */
	public function monCompte(): void
	{
		$client = exigerClientConnecte();

		$customerModel = new CustomerModel(Flight::db());
		$commandes = $customerModel->historiqueCommandes($client['id']);

		$contenu = rendreVue('customer_auth/account', [
			'client' => $client,
			'commandes' => $commandes,
		]);

		rendrePage('Mon compte', $contenu);
	}

	/**
	 * Affiche les détails d'une commande.
	 */
	public function detailsCommande(int $orderId): void
	{
		$client = exigerClientConnecte();

		$customerModel = new CustomerModel(Flight::db());
		$details = $customerModel->detailsCommande($orderId, $client['id']);

		if ($details === null) {
			flash('erreur', 'Commande introuvable.');
			rediriger('/client/mon-compte');
		}

		$contenu = rendreVue('customer_auth/order_details', [
			'client' => $client,
			'details' => $details,
		]);

		rendrePage('Détails de la commande #' . $orderId, $contenu);
	}
}
