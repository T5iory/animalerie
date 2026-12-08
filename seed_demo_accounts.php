<?php
// Script pour ajouter les comptes de démonstration
require_once __DIR__ . '/app/config/bootstrap.php';

try {
	$db = Flight::db();

	// Comptes clients de démonstration
	$demoCustomers = [
		[
			'nom' => 'Demo',
			'prenom' => 'Client',
			'telephone' => '034 00 000 01',
			'email' => 'client@demo.com',
			'adresse' => 'Adresse demo client',
			'password' => 'demo123'
		],
	];

	// Vérifier si les comptes existent déjà
	foreach ($demoCustomers as $customer) {
		$stmt = $db->prepare('SELECT id FROM customers WHERE email = ?');
		$stmt->execute([$customer['email']]);
		if ($stmt->fetch() === false) {
			$passwordHash = password_hash($customer['password'], PASSWORD_DEFAULT);
			$stmt = $db->prepare(
				'INSERT INTO customers (nom, prenom, telephone, email, adresse, password_hash) VALUES (?, ?, ?, ?, ?, ?)'
			);
			$stmt->execute([
				$customer['nom'],
				$customer['prenom'],
				$customer['telephone'],
				$customer['email'],
				$customer['adresse'],
				$passwordHash
			]);
			echo "✓ Client demo créé : {$customer['email']}\n";
		} else {
			echo "○ Client demo existe déjà : {$customer['email']}\n";
		}
	}

	// Comptes staff de démonstration (users table)
	$demoUsers = [
		[
			'nom' => 'Demo Vendeur',
			'email' => 'vendeur@demo.com',
			'role' => 'vendeur',
			'password' => 'demo123'
		],
		[
			'nom' => 'Demo Gestionnaire',
			'email' => 'gestionnaire@demo.com',
			'role' => 'gestionnaire',
			'password' => 'demo123'
		],
		[
			'nom' => 'Demo Admin',
			'email' => 'admin@demo.com',
			'role' => 'admin',
			'password' => 'demo123'
		],
	];

	foreach ($demoUsers as $user) {
		$stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
		$stmt->execute([$user['email']]);
		if ($stmt->fetch() === false) {
			$passwordHash = password_hash($user['password'], PASSWORD_DEFAULT);
			$stmt = $db->prepare(
				'INSERT INTO users (nom, email, password_hash, role) VALUES (?, ?, ?, ?)'
			);
			$stmt->execute([
				$user['nom'],
				$user['email'],
				$passwordHash,
				$user['role']
			]);
			echo "✓ User demo créé : {$user['email']} ({$user['role']})\n";
		} else {
			echo "○ User demo existe déjà : {$user['email']} ({$user['role']})\n";
		}
	}

	echo "\nComptes de démonstration ajoutés avec succès !\n";
	echo "\nIdentifiants de connexion :\n";
	echo "--------------------------------\n";
	echo "Client : client@demo.com / demo123\n";
	echo "Vendeur : vendeur@demo.com / demo123\n";
	echo "Gestionnaire : gestionnaire@demo.com / demo123\n";
	echo "Admin : admin@demo.com / demo123\n";

} catch (Exception $e) {
	echo "Erreur : " . $e->getMessage() . "\n";
}
