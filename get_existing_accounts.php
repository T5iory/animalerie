<?php
// Script pour lister les comptes existants
require_once __DIR__ . '/app/config/bootstrap.php';

try {
	$db = Flight::db();

	echo "=== Comptes Clients ===\n";
	$stmt = $db->query('SELECT id, nom, prenom, email FROM customers WHERE deleted_at IS NULL LIMIT 10');
	$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
	if (empty($customers)) {
		echo "Aucun client trouvé.\n";
	} else {
		foreach ($customers as $c) {
			$hasPassword = !empty($c['password_hash']) ? ' (avec mot de passe)' : ' (sans mot de passe)';
			echo "ID {$c['id']}: {$c['prenom']} {$c['nom']} - {$c['email']}{$hasPassword}\n";
		}
	}

	echo "\n=== Comptes Staff ===\n";
	$stmt = $db->query('SELECT id, nom, email, role FROM users LIMIT 10');
	$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
	if (empty($users)) {
		echo "Aucun user trouvé.\n";
	} else {
		foreach ($users as $u) {
			echo "ID {$u['id']}: {$u['nom']} - {$u['email']} ({$u['role']})\n";
		}
	}

} catch (Exception $e) {
	echo "Erreur : " . $e->getMessage() . "\n";
}
