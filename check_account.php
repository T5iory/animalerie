<?php
// Script pour vérifier l'état d'un compte
require_once __DIR__ . '/app/config/bootstrap.php';

try {
	$db = Flight::db();
	$email = 'mialy@patte.fr';

	echo "=== Vérification du compte : $email ===\n\n";

	// Vérifier dans customers
	$stmt = $db->prepare('SELECT id, nom, prenom, email, password_hash FROM customers WHERE email = ? AND deleted_at IS NULL');
	$stmt->execute([$email]);
	$customer = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($customer !== false) {
		echo "✓ Client trouvé dans la table customers :\n";
		echo "  ID : {$customer['id']}\n";
		echo "  Nom : {$customer['prenom']} {$customer['nom']}\n";
		echo "  Email : {$customer['email']}\n";
		if (empty($customer['password_hash'])) {
			echo "  ⚠ Password_hash : VIDE (pas de mot de passe défini)\n";
		} else {
			echo "  ✓ Password_hash : Défini\n";
		}
	} else {
		echo "✗ Client non trouvé dans la table customers\n";
	}

	echo "\n";

	// Vérifier dans users (staff)
	$stmt = $db->prepare('SELECT id, nom, email, role, password_hash FROM users WHERE email = ?');
	$stmt->execute([$email]);
	$user = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($user !== false) {
		echo "✓ Compte trouvé dans la table users (staff) :\n";
		echo "  ID : {$user['id']}\n";
		echo "  Nom : {$user['nom']}\n";
		echo "  Email : {$user['email']}\n";
		echo "  Rôle : {$user['role']}\n";
		echo "  ✓ Password_hash : Défini\n";
	} else {
		echo "✗ Compte non trouvé dans la table users\n";
	}

	echo "\n=== Test de vérification du mot de passe ===\n";
	$testPassword = 'motdepasse';

	if ($customer !== false && !empty($customer['password_hash'])) {
		$valid = password_verify($testPassword, $customer['password_hash']);
		echo "Customer : " . ($valid ? "✓ MOT DE PASSE CORRECT" : "✗ MOT DE PASSE INCORRECT") . "\n";
	}

	if ($user !== false) {
		$valid = password_verify($testPassword, $user['password_hash']);
		echo "User (staff) : " . ($valid ? "✓ MOT DE PASSE CORRECT" : "✗ MOT DE PASSE INCORRECT") . "\n";
	}

} catch (Exception $e) {
	echo "Erreur : " . $e->getMessage() . "\n";
}
