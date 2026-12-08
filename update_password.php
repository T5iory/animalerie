<?php
// Script pour mettre à jour le mot de passe d'un client
require_once __DIR__ . '/app/config/bootstrap.php';

try {
	$db = Flight::db();
	$email = 'mialy@patte.fr';
	$newPassword = 'motdepasse';

	// Vérifier si le client existe
	$stmt = $db->prepare('SELECT id, nom, prenom FROM customers WHERE email = ? AND deleted_at IS NULL');
	$stmt->execute([$email]);
	$client = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($client === false) {
		echo "Client non trouvé : $email\n";
	} else {
		// Mettre à jour le mot de passe
		$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
		$stmt = $db->prepare('UPDATE customers SET password_hash = ? WHERE email = ?');
		$stmt->execute([$passwordHash, $email]);

		echo "✓ Mot de passe mis à jour pour : {$client['prenom']} {$client['nom']} ($email)\n";
		echo "  Nouveau mot de passe : $newPassword\n";
	}

} catch (Exception $e) {
	echo "Erreur : " . $e->getMessage() . "\n";
}
