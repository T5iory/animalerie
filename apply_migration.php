<?php
// Script temporaire pour appliquer la migration de la base de données
require_once __DIR__ . '/app/config/bootstrap.php';

try {
	Flight::db()->exec("ALTER TABLE customers ADD COLUMN password_hash TEXT");
	echo "Migration appliquée avec succès : colonne password_hash ajoutée à la table customers.\n";
} catch (Exception $e) {
	if (str_contains($e->getMessage(), 'duplicate column name')) {
		echo "La colonne password_hash existe déjà. Migration déjà appliquée.\n";
	} else {
		echo "Erreur lors de la migration : " . $e->getMessage() . "\n";
	}
}
